import type { Metadata } from "next";
import { Download } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { AutoRefresh } from "@/components/runs/auto-refresh";
import { Pagination } from "@/components/runs/pagination";
import { ExportsTable } from "@/components/exports/exports-table";
import { Card } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet } from "@/lib/api/server";
import type { Export } from "@/lib/api/types";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("exports.title"),
};

const perPage = 20;
const apiBaseUrl = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

type ExportsPageProps = {
  searchParams: Promise<{ page?: string }>;
};

export default async function ExportsPage({ searchParams }: ExportsPageProps) {
  const params = await searchParams;
  const page = Math.max(1, Number.parseInt(params.page ?? "1", 10) || 1);

  const query = new URLSearchParams({
    per_page: String(perPage),
    page: String(page),
  });

  const { data: exports, meta } = await serverApiGet<Export[]>(
    `/exports?${query.toString()}`,
  );

  const hasPending = exports.some(
    (item) => item.status === "pending" || item.status === "processing",
  );

  return (
    <div className="mx-auto max-w-6xl">
      <PageHeader
        title={t("exports.title")}
        subtitle={t("exports.subtitle")}
        action={<AutoRefresh enabled={hasPending} />}
      />

      <Card>
        {exports.length === 0 ? (
          <div className="p-5">
            <EmptyState
              icon={Download}
              title={t("exports.empty")}
              description={t("exports.emptyHint")}
            />
          </div>
        ) : (
          <>
            <ExportsTable exports={exports} apiBaseUrl={apiBaseUrl} />
            {meta ? (
              <Pagination meta={meta} basePath="/exports" query={{}} />
            ) : null}
          </>
        )}
      </Card>
    </div>
  );
}
