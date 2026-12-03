import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ArrowRight } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { ServiceSettingsForm } from "@/components/services/service-settings-form";
import { Badge } from "@/components/ui/badge";
import { buttonVariants } from "@/components/ui/button";
import { serverApiGet, ServerApiError } from "@/lib/api/server";
import type { CrawlService } from "@/lib/api/types";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("services.settingsTitle"),
};

type ServiceSettingsPageProps = {
  params: Promise<{ key: string }>;
};

async function fetchService(key: string): Promise<CrawlService> {
  try {
    const { data } = await serverApiGet<CrawlService>(
      `/services/${encodeURIComponent(key)}`,
    );
    return data;
  } catch (error) {
    if (error instanceof ServerApiError && error.status === 404) {
      notFound();
    }
    throw error;
  }
}

export default async function ServiceSettingsPage({
  params,
}: ServiceSettingsPageProps) {
  const { key } = await params;
  const service = await fetchService(key);

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <PageHeader
        title={service.name}
        subtitle={t("services.settingsSubtitle")}
        action={
          <Link
            href="/services"
            className={buttonVariants({ variant: "outline", size: "sm" })}
          >
            <ArrowRight className="h-4 w-4" aria-hidden />
            {t("services.backToServices")}
          </Link>
        }
      />

      <div className="flex items-center gap-2">
        <Badge variant={service.enabled ? "success" : "neutral"}>
          {service.enabled ? t("common.enabled") : t("common.disabled")}
        </Badge>
        <span className="text-xs text-slate-500" dir="ltr">
          {service.key}
        </span>
      </div>

      <ServiceSettingsForm service={service} />
    </div>
  );
}
