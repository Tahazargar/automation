import Link from "next/link";
import { Clock, History, Settings } from "lucide-react";
import type { CrawlService } from "@/lib/api/types";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { StartRunButton } from "@/components/services/start-run-button";
import { formatDateTime } from "@/lib/format";
import { t } from "@/lib/i18n";

export function ServiceCard({ service }: { service: CrawlService }) {
  return (
    <Card>
      <CardHeader className="flex flex-row items-start justify-between gap-3">
        <div>
          <CardTitle>{service.name}</CardTitle>
          <p className="mt-1 text-xs text-slate-500" dir="ltr">
            {service.key}
          </p>
        </div>
        <Badge variant={service.enabled ? "success" : "neutral"}>
          {service.enabled ? t("common.enabled") : t("common.disabled")}
        </Badge>
      </CardHeader>

      <CardContent className="space-y-4">
        <dl className="grid grid-cols-2 gap-3 text-sm">
          <div>
            <dt className="text-xs text-slate-500">{t("services.driver")}</dt>
            <dd className="mt-0.5 font-medium text-slate-800" dir="ltr">
              {service.driver}
            </dd>
          </div>
          <div>
            <dt className="text-xs text-slate-500">{t("services.schedule")}</dt>
            <dd className="mt-0.5 flex items-center gap-1 font-medium text-slate-800">
              <Clock className="h-3.5 w-3.5 text-slate-400" aria-hidden />
              {service.schedule ? (
                <span dir="ltr">{service.schedule}</span>
              ) : (
                t("services.noSchedule")
              )}
            </dd>
          </div>
          <div className="col-span-2">
            <dt className="text-xs text-slate-500">
              {t("services.lastSynced")}
            </dt>
            <dd className="mt-0.5 text-slate-700">
              {service.last_synced_at
                ? formatDateTime(service.last_synced_at)
                : t("common.never")}
            </dd>
          </div>
        </dl>

        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
          <StartRunButton serviceKey={service.key} />
          <div className="flex items-center gap-4">
            <Link
              href={`/services/${encodeURIComponent(service.key)}`}
              className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700"
            >
              <Settings className="h-3.5 w-3.5" aria-hidden />
              {t("services.editSettings")}
            </Link>
            <Link
              href={`/runs?service=${encodeURIComponent(service.key)}`}
              className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700"
            >
              <History className="h-3.5 w-3.5" aria-hidden />
              {t("services.viewRuns")}
            </Link>
          </div>
        </div>
      </CardContent>
    </Card>
  );
}
