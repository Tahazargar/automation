import type { Metadata } from "next";
import { Boxes } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { ServiceCard } from "@/components/services/service-card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet } from "@/lib/api/server";
import type { CrawlService } from "@/lib/api/types";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("services.title"),
};

export default async function ServicesPage() {
  const { data: services } = await serverApiGet<CrawlService[]>("/services");

  return (
    <div className="mx-auto max-w-6xl">
      <PageHeader
        title={t("services.title")}
        subtitle={t("services.subtitle")}
      />

      {services.length === 0 ? (
        <EmptyState
          icon={Boxes}
          title={t("services.empty")}
          description={t("services.emptyHint")}
        />
      ) : (
        <>
          <p className="mb-4 text-xs text-slate-500">
            {t("services.syncedHint")}
          </p>
          <div className="grid gap-4 md:grid-cols-2">
            {services.map((service) => (
              <ServiceCard key={service.id} service={service} />
            ))}
          </div>
        </>
      )}
    </div>
  );
}
