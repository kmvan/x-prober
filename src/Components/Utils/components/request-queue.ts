/**
 * 通用请求队列（Request Queue）
 *
 * 作用：把「立刻发出」的请求改成「按并发上限排队执行」，
 * 避免同一时刻打出大量请求（前端限流 / 后端保护 / 页面首屏稳定）。
 *
 * 语义约定：
 * - FIFO：先入队先执行；
 * - 并发上限运行时可调：调小不会打断已在执行的任务，只是不再启动新的任务；调大立刻放行；
 * - 排队期间被 abort 的任务：立刻出队并 reject AbortError，任务函数根本不会执行；
 * - 已开始执行的任务：signal 透传给任务内部（例如 fetch），由任务自己处理取消；
 * - 单个任务失败只影响它自己，不会阻塞队列后续任务；
 * - 队列是「模块级单例」还是「独立实例」由调用方决定：createRequestQueue() 各自独立。
 */

/** 默认并发上限 */
export const DEFAULT_QUEUE_CONCURRENCY = 3;

export type QueueTaskContext = {
  /** 调用方传入的 signal，可能已经 abort */
  signal?: AbortSignal | undefined;
};

/** 队列任务：接收上下文，返回一个 Promise */
export type QueueTask<T> = (ctx: QueueTaskContext) => Promise<T>;

export type QueueRunOptions = {
  /** 取消信号：排队中被 abort 则不会发出请求 */
  signal?: AbortSignal | undefined;
};

export type RequestQueueOptions = {
  /** 并发上限，默认 3，最小 1 */
  concurrency?: number | undefined;
  /** 队列名，仅用于调试 */
  name?: string | undefined;
};

export type QueueStats = {
  /** 等待执行的任务数 */
  pending: number;
  /** 正在执行的任务数 */
  active: number;
  /** 当前并发上限 */
  concurrency: number;
};

export interface RequestQueue {
  /** 把任务放进队列，返回其执行结果 */
  run<T>(task: QueueTask<T>, options?: QueueRunOptions): Promise<T>;
  /** 运行时调整并发上限，立即生效 */
  setConcurrency(concurrency: number): void;
  /** 当前并发上限 */
  getConcurrency(): number;
  /** 队列快照：pending / active / concurrency */
  stats(): QueueStats;
  /** 清空所有排队中的任务（以 AbortError 拒绝），在执行的任务不受影响 */
  clear(reason?: string): void;
  /** 队列彻底排空（pending = 0 且 active = 0）时 resolve */
  onIdle(): Promise<void>;
}

/** 统一的 AbortError，保证 DOMException 不可用时（SSR / 老环境）也能识别 */
const createAbortError = (message = "The user aborted a request."): Error => {
  if (typeof DOMException === "function") {
    return new DOMException(message, "AbortError");
  }
  const error = new Error(message);
  error.name = "AbortError";
  return error;
};

const normalizeConcurrency = (value: number, fallback: number): number => {
  if (!Number.isFinite(value)) return fallback;
  const next = Math.floor(value);
  return next < 1 ? 1 : next;
};

type QueuedTask = {
  run: () => Promise<unknown>;
  resolve: (value: unknown) => void;
  reject: (reason?: unknown) => void;
  signal?: AbortSignal | undefined;
  onAbort?: (() => void) | undefined;
  started: boolean;
};

export function createRequestQueue(options: RequestQueueOptions = {}): RequestQueue {
  const name = options.name ?? "request-queue";
  let concurrency = normalizeConcurrency(
    options.concurrency ?? DEFAULT_QUEUE_CONCURRENCY,
    DEFAULT_QUEUE_CONCURRENCY,
  );

  const pending: QueuedTask[] = [];
  let active = 0;
  const idleWaiters: Array<() => void> = [];

  const isIdle = (): boolean => pending.length === 0 && active === 0;

  const flushIdleWaiters = (): void => {
    if (!isIdle()) return;
    const waiters = idleWaiters.splice(0, idleWaiters.length);
    waiters.forEach((resolve) => resolve());
  };

  const detachAbortListener = (task: QueuedTask): void => {
    if (task.signal && task.onAbort) {
      task.signal.removeEventListener("abort", task.onAbort);
      task.onAbort = undefined;
    }
  };

  /** 启动一个任务；无论成功失败都会归还并发名额 */
  function start(task: QueuedTask): void {
    task.started = true;
    detachAbortListener(task);
    active += 1;
    void (async () => {
      try {
        task.resolve(await task.run());
      } catch (error) {
        task.reject(error);
      } finally {
        active -= 1;
        drain();
      }
    })();
  }

  /** 只要还有名额就把队首任务放出去 */
  function drain(): void {
    while (active < concurrency && pending.length > 0) {
      const task = pending.shift();
      if (task) start(task);
    }
    flushIdleWaiters();
  }

  const run = <T>(task: QueueTask<T>, runOptions: QueueRunOptions = {}): Promise<T> =>
    new Promise<T>((resolve, reject) => {
      const signal = runOptions.signal;

      // 已经取消：直接失败，连队列都不进
      if (signal?.aborted) {
        reject(createAbortError());
        return;
      }

      const entry: QueuedTask = {
        run: () => task({ signal }),
        resolve: resolve as unknown as (value: unknown) => void,
        reject,
        signal,
        started: false,
      };

      if (signal) {
        entry.onAbort = () => {
          // 已开始执行的任务由任务内部的 signal 处理，这里只处理「还在排队」的
          if (entry.started) return;
          const index = pending.indexOf(entry);
          if (index === -1) return;
          pending.splice(index, 1);
          detachAbortListener(entry);
          reject(createAbortError());
          flushIdleWaiters();
        };
        signal.addEventListener("abort", entry.onAbort, { once: true });
      }

      pending.push(entry);
      drain();
    });

  const setConcurrency = (value: number): void => {
    concurrency = normalizeConcurrency(value, concurrency);
    // 调大时立刻放行；调小时不打断在途任务
    drain();
  };

  const getConcurrency = (): number => concurrency;

  const stats = (): QueueStats => ({
    pending: pending.length,
    active,
    concurrency,
  });

  const clear = (reason = `Request queue "${name}" was cleared.`): void => {
    const tasks = pending.splice(0, pending.length);
    tasks.forEach((task) => {
      detachAbortListener(task);
      task.reject(createAbortError(reason));
    });
    flushIdleWaiters();
  };

  const onIdle = (): Promise<void> =>
    isIdle()
      ? Promise.resolve()
      : new Promise<void>((resolve) => {
          idleWaiters.push(resolve);
        });

  return {
    run,
    setConcurrency,
    getConcurrency,
    stats,
    clear,
    onIdle,
  };
}
