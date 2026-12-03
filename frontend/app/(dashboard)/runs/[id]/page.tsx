import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ArrowRight, History } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { AutoRefresh } from "@/components/runs/auto-refresh";
import { Pagination } from "@/components/runs/pagination";
import { RunStatusBadge } from "@/components/runs/run-status-badge";
import { RunTriggerBadge } from "@/components/runs/run-trigger-badge";
import { Alert } from "@/components/ui/alert";
import { Badge, type BadgeProps } from "@/components/ui/badge";
import { buttonVariants } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet, ServerApiError } from "@/lib/api/server";
import type { CrawlRun, CrawlRunLog } from "@/lib/api/types";
import { formatDateTime, formatDuration, formatNumber } from "@/lib/format";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";

export const metadata: Metadata = {
  title: t("runs.title"),
};

const logsPerPage = 30;

const logLevelVariant: Record<string, BadgeProps["variant"]> = {
  info: "default",
  warning: "warning",
  error: "danger",
  debug: "neutral",
};

type RunDetailProps = {
  params: Promise<{ id: string }>;
  searchParams: Promise<{ page?: string }>;
};

async function fetchRun(id: string): Promise<CrawlRun> {
  try {
    const { data } = await serverApiGet<CrawlRun>(
      `/runs/${encodeURIComponent(id)}`,
    );
    return data;
  } catch (error) {
    if (error instanceof ServerApiError && error.status === 404) {
      notFound();
    }
    throw error;
  }
}

function StatBlock({
  label,
  value,
  danger,
}: {
  label: string;
  value: string;
  danger?: boolean;
}) {
  return (
    <Card className="p-4">
      <p className="text-xs text-slate-500">{label}</p>
      <p
        className={cn(
          "mt-1 text-lg font-bold",
          danger ? "text-rose-600" : "text-slate-900",
        )}
      >
        {value}
      </p>
    </Card>
  );
}

export default async function RunDetailPage({
  params,
  searchParams,
}: RunDetailProps) {
  const { id } = await params;
  const { page: pageParam } = await searchParams;
  const page = Math.max(1, Number.parseInt(pageParam ?? "1", 10) || 1);

  const run = await fetchRun(id);
  const { data: logs, meta } = await serverApiGet<CrawlRunLog[]>(
    `/runs/${run.id}/logs?per_page=${logsPerPage}&page=${page}`,
  );

  const isActive = run.status === "pending" || run.status === "running";

  return (
    <div className="mx-auto max-w-6xl space-y-6">
      <PageHeader
        title={`${run.service_name} · #${formatNumber(run.id)}`}
        subtitle={t("runs.detailSubtitle")}
        action={
          <Link
            href="/runs"
            className={buttonVariants({ variant: "outline", size: "sm" })}
          >
            <ArrowRight className="h-4 w-4" aria-hidden />
            {t("runs.backToRuns")}
          </Link>
        }
      />

      <Card>
        <CardContent className="flex flex-wrap items-center gap-3">
          <RunStatusBadge status={run.status} />
          <RunTriggerBadge trigger={run.trigger} />
          <Badge variant="neutral">
            <span dir="ltr">{run.driver}</span>
          </Badge>
          <span className="text-xs text-slate-500" dir="ltr">
            {run.service_key}
          </span>
          <div className="ms-auto">
            <AutoRefresh enabled={isActive} />
          </div>
        </CardContent>
      </Card>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatBlock
          label={t("runs.targets")}
          value={`${formatNumber(run.targets_processed)} / ${formatNumber(
            run.targets_total,
          )}`}
        />
        <StatBlock
          label={t("runs.found")}
          value={formatNumber(run.items_found)}
        />
        <StatBlock
          label={t("runs.newItems")}
          value={formatNumber(run.items_new)}
        />
        <StatBlock
          label={t("runs.updatedItems")}
          value={formatNumber(run.items_updated)}
        />
        <StatBlock
          label={t("runs.errors")}
          value={formatNumber(run.errors_count)}
          danger={run.errors_count > 0}
        />
        <StatBlock
          label={t("runs.duration")}
          value={formatDuration(run.duration_ms)}
        />
        <StatBlock
          label={t("runs.startedAt")}
          value={formatDateTime(run.started_at)}
        />
        <StatBlock
          label={t("runs.finishedAt")}
          value={formatDateTime(run.finished_at)}
        />
      </div>

      {run.error_message ? (
        <Alert variant="error">{run.error_message}</Alert>
      ) : null}

      <Card>
        <CardHeader>
          <CardTitle>{t("runs.logs")}</CardTitle>
        </CardHeader>
        <CardContent>
          {logs.length === 0 ? (
            <EmptyState
              icon={History}
              title={t("runs.noLogs")}
              description={t("runs.detailSubtitle")}
            />
          ) : (
            <ul className="space-y-3">
              {logs.map((log) => (
                <li key={log.id} className="flex gap-3">
                  <Badge variant={logLevelVariant[log.level] ?? "neutral"}>
                    <span dir="ltr">{log.level}</span>
                  </Badge>
                  <div className="min-w-0 flex-1">
                    <p className="text-sm text-slate-800">{log.message}</p>
                    {Object.keys(log.context).length > 0 ? (
                      <pre
                        dir="ltr"
                        className="mt-1 overflow-x-auto rounded bg-slate-50 p-2 text-[11px] text-slate-500"
                      >
                        {JSON.stringify(log.context, null, 2)}
                      </pre>
                    ) : null}
                  </div>
                  <time className="shrink-0 text-xs text-slate-400">
                    {formatDateTime(log.created_at)}
                  </time>
                </li>
              ))}
            </ul>
          )}
        </CardContent>
        {meta ? (
          <Pagination meta={meta} basePath={`/runs/${run.id}`} query={{}} />
        ) : null}
      </Card>
    </div>
  );
}
