import { createRequestQueue } from "../Utils/components/request-queue.js";
import { WindowConfig } from "../WindowConfig/components/index.js";

type ServerFetchProps<T> = {
  data: T | null;
  status: number;
};

const isDev = import.meta.env?.MODE === "development";

export const serverFetchRoute = (action: string) =>
  `${isDev ? "/api" : window.location.pathname}?action=${action}`;

/**
 * 全局唯一的请求队列：所有 serverFetch 请求共用一个并发池。
 * 默认并发 3（可以用 setServerFetchConcurrency 随时调整）。
 */
export const serverFetchQueue = createRequestQueue({
  concurrency: 1,
  name: "server-fetch",
});

/** 运行时调整并发上限，改完立即生效（已在执行中的请求不受影响） */
export const setServerFetchConcurrency = (concurrency: number): void =>
  serverFetchQueue.setConcurrency(concurrency);

/** 当前并发上限 */
export const getServerFetchConcurrency = (): number => serverFetchQueue.getConcurrency();

/** 队列快照：pending / active / concurrency */
export const getServerFetchStats = () => serverFetchQueue.stats();

/** 队列排空后 resolve，用于「等所有请求结束再跳转」这类场景 */
export const whenServerFetchIdle = (): Promise<void> => serverFetchQueue.onIdle();

/** 清空排队中的请求（不会打断已在执行的请求） */
export const clearServerFetchQueue = (reason?: string): void => serverFetchQueue.clear(reason);

/**
 * 走队列的 serverFetch。
 *
 * 与原实现的差异：
 * 1. 请求不再立即发出，而是进队列按并发上限执行（默认 3 个同时在途）；
 * 2. 排队期间被 abort 的请求不会发出，直接以 AbortError 失败；
 * 3. 队列名额覆盖「fetch + 读取 body + 解析 JSON」整个过程，
 *    所以并发上限是真正的在途请求数上限，而不是只有首包。
 *
 * 其余行为（返回结构、JSON 解析失败时 data = null、错误照常 reject）保持不变。
 */
export const serverFetch = <T>(
  action: string,
  opts: RequestInit = {},
): Promise<ServerFetchProps<T>> => {
  const fetchOpts: RequestInit = {
    cache: "no-cache",
    credentials: "omit",
    headers: {
      "Content-Type": "application/json",
      ...(WindowConfig.AUTHORIZATION ? { Authorization: WindowConfig.AUTHORIZATION } : {}),
    },
    method: "GET",
    ...opts,
  };

  return serverFetchQueue.run(
    async ({ signal }) => {
      const res = await fetch(serverFetchRoute(action), {
        ...fetchOpts,
        signal: signal ?? undefined,
      });
      let data: T | null = null;
      try {
        data = (await res.json()) as T;
      } catch (e: unknown) {
        if (e instanceof Error && (e.name === "AbortError" || opts.signal?.aborted)) {
          throw e;
        }
        data = null;
      }
      return {
        data,
        status: res.status,
      };
    },
    { signal: opts.signal ?? undefined },
  );
};
