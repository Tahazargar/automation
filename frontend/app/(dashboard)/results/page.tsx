import type { Metadata } from "next";
import { Table2 } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { Pagination } from "@/components/runs/pagination";
import { ExportButtons } from "@/components/results/export-buttons";
import { ResultsFilter } from "@/components/results/results-filter";
import { ResultsTable } from "@/components/results/results-table";
import { Card } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet } from "@/lib/api/server";
import type { CrawlItem, CrawlService } from "@/lib/api/types";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("results.title"),
};

const perPage = 20;

type ResultsPageProps = {
  searchParams: Promise<{
    service?: string;
    q?: string;
    page?: string;
  }>;
};

export default async function ResultsPage({ searchParams }: ResultsPageProps) {
  const params = await searchParams;
  const service = params.service?.trim() || undefined;
  const q = params.q?.trim() || undefined;
  const page = Math.max(1, Number.parseInt(params.page ?? "1", 10) || 1);

  const query = new URLSearchParams();
  if (service) {
    query.set("service", service);
  }
  if (q) {
    query.set("q", q);
  }
  query.set("per_page", String(perPage));
  query.set("page", String(page));

  const [{ data: items, meta }, { data: services }] = await Promise.all([
    serverApiGet<CrawlItem[]>(`/results?${query.toString()}`),
    serverApiGet<CrawlService[]>("/services"),
  ]);

  return (
    <div className="mx-auto max-w-6xl">
      <PageHeader
        title={t("results.title")}
        subtitle={t("results.subtitle")}
        action={<ExportButtons service={service} q={q} />}
      />

      <Card>
        <ResultsFilter services={services} service={service} q={q} />

        {items.length === 0 ? (
          <div className="p-5">
            <EmptyState
              icon={Table2}
              title={t("results.empty")}
              description={t("results.emptyHint")}
            />
          </div>
        ) : (
          <>
            <ResultsTable items={items} />
            {meta ? (
              <Pagination
                meta={meta}
                basePath="/results"
                query={{ service, q }}
              />
            ) : null}
          </>
        )}
      </Card>
    </div>
  );
}
