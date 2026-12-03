import type { Metadata } from "next";
import { History } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { Pagination } from "@/components/runs/pagination";
import { RunsFilter } from "@/components/runs/runs-filter";
import { RunsTable } from "@/components/runs/runs-table";
import { Card } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet } from "@/lib/api/server";
import type { CrawlRun, CrawlRunStatus, CrawlService } from "@/lib/api/types";
import { t } from "@/lib/i18n";
import { runStatuses } from "@/lib/runs";

export const metadata: Metadata = {
  title: t("runs.title"),
};

const perPage = 15;

type RunsPageProps = {
  searchParams: Promise<{
    status?: string;
    service?: string;
    page?: string;
  }>;
};

export default async function RunsPage({ searchParams }: RunsPageProps) {
  const params = await searchParams;
  const status =
    params.status && (runStatuses as readonly string[]).includes(params.status)
      ? (params.status as CrawlRunStatus)
      : undefined;
  const service = params.service?.trim() || undefined;
  const page = Math.max(1, Number.parseInt(params.page ?? "1", 10) || 1);

  const query = new URLSearchParams();
  if (status) {
    query.set("status", status);
  }
  if (service) {
    query.set("service", service);
  }
  query.set("per_page", String(perPage));
  query.set("page", String(page));

  const [{ data: runs, meta }, { data: services }] = await Promise.all([
    serverApiGet<CrawlRun[]>(`/runs?${query.toString()}`),
    serverApiGet<CrawlService[]>("/services"),
  ]);

  return (
    <div className="mx-auto max-w-6xl">
      <PageHeader title={t("runs.title")} subtitle={t("runs.subtitle")} />

      <Card>
        <RunsFilter services={services} status={status} service={service} />

        {runs.length === 0 ? (
          <div className="p-5">
            <EmptyState
              icon={History}
              title={t("runs.empty")}
              description={t("runs.emptyHint")}
            />
          </div>
        ) : (
          <>
            <RunsTable runs={runs} />
            {meta ? (
              <Pagination
                meta={meta}
                basePath="/runs"
                query={{ status, service }}
              />
            ) : null}
          </>
        )}
      </Card>
    </div>
  );
}
