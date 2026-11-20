import { DownloadCloud, Link } from "lucide-react";
import { type FC, useEffect, useMemo, useState } from "react";
import { useShallow } from "zustand/react/shallow";
import { serverFetch } from "@/Components/Fetch/server-fetch.js";
import { gettext } from "@/Components/Language/index.js";
import { Placeholder } from "@/Components/Placeholder/index.js";
import { OK } from "@/Components/Rest/http-status.js";
import type { FetchStatus } from "@/Components/Utils/components/fetch-status.js";
import { UiError } from "@/Components/ui/error/index.js";
import { ServerBenchmarkMyServer } from "./my-server.js";
import { ServerBenchmarkItem } from "./server-item.js";
import styles from "./servers.module.scss";
import { useServerBenchmark } from "./use-server-benchmark.js";
import type { ServerBenchmarkProps } from "./types.js";

export const ServerBenchmarkServers: FC = () => {
  const [fetchStatus, setFetchStatus] = useState<FetchStatus>("loading");
  const { servers, setServers, setMaxMarks, maxMarks } =
    useServerBenchmark(
      useShallow((s) => ({
        maxMarks: s.maxMarks,
        servers: s.servers,
        setMaxMarks: s.setMaxMarks,
        setServers: s.setServers,
      }))
    );
  useEffect(() => {
    const fetchData = async () => {
      setFetchStatus("loading");
      const { data, status } =
        await serverFetch<ServerBenchmarkProps[]>("benchmarkServers");
      if (!data?.length || status !== OK) {
        setFetchStatus("error");
        return;
      }
      const processedServers = data.map((item) => ({
        ...item,
        total: item.detail
          ? Object.values(item.detail).reduce((a, b) => a + b, 0)
          : 0,
      }));
      processedServers.sort((a, b) => b.total - a.total);
      const highestMark = processedServers[0]?.total ?? 0;
      setServers(processedServers);
      setMaxMarks(highestMark);
      setFetchStatus("idle");
    };

    fetchData();
  }, [setServers, setMaxMarks]);
  const results = useMemo(() => {
    return servers
      .filter((server) => server.detail) // 过滤掉没有 detail 的数据，避免产生 null 节点
      .map(({ name, url, date, probeUrl, binUrl, detail }) => {
        // 这里的断言是安全的，因为上面 filter 过了
        const { cpu = 0, read = 0, write = 0 } = detail;

        const proberLink = probeUrl ? (
          <a
            className={styles.link}
            href={probeUrl}
            rel="noreferrer"
            target="_blank"
            title={gettext("Visit probe page")}
          >
            <Link />
          </a>
        ) : null;
        const binLink = binUrl ? (
          <a
            className={styles.link}
            href={binUrl}
            rel="noreferrer"
            target="_blank"
            title={gettext("Download speed test")}
          >
            <DownloadCloud />
          </a>
        ) : null;
        const title = (
          <a
            className={styles.title}
            href={url}
            rel="noreferrer"
            target="_blank"
            title={gettext("Visit the official website")}
          >
            {name}
          </a>
        );
        return (
          <ServerBenchmarkItem
            date={date}
            header={
              <>
                {title}
                {proberLink}
                {binLink}
              </>
            }
            key={name}
            marks={{ cpu, read, write }}
            maxMarks={maxMarks}
          />
        );
      });
  }, [servers, maxMarks]);
  return (
    <div className={styles.main}>
      <ServerBenchmarkMyServer />
      {fetchStatus === "loading" &&
        Array.from({ length: 5 }).map((_, i) => (
          <Placeholder key={`server-benchmark-placeholder-${String(i)}`} />
        ))}
      {fetchStatus === "idle" && results}
      {fetchStatus === "error" && (
        <UiError>{gettext("Can not fetch marks data from GitHub.")}</UiError>
      )}
    </div>
  );
};
