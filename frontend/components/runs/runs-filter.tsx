import Link from "next/link";
import { Filter, RotateCcw } from "lucide-react";
import type { CrawlService } from "@/lib/api/types";
import { Button } from "@/components/ui/button";
import { Select } from "@/components/ui/select";
import { t } from "@/lib/i18n";
import { runStatuses, runStatusTranslation } from "@/lib/runs";

type RunsFilterProps = {
  services: CrawlService[];
  status?: string;
  service?: string;
};

export function RunsFilter({ services, status, service }: RunsFilterProps) {
  return (
    <form
      method="get"
      action="/runs"
      className="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4"
    >
      <div className="min-w-40">
        <label
          htmlFor="filter-status"
          className="mb-1 block text-xs font-medium text-slate-500"
        >
          {t("common.status")}
        </label>
        <Select id="filter-status" name="status" defaultValue={status ?? ""}>
          <option value="">{t("runs.allStatuses")}</option>
          {runStatuses.map((value) => (
            <option key={value} value={value}>
              {t(runStatusTranslation[value])}
            </option>
          ))}
        </Select>
      </div>

      <div className="min-w-48">
        <label
          htmlFor="filter-service"
          className="mb-1 block text-xs font-medium text-slate-500"
        >
          {t("runs.columnService")}
        </label>
        <Select id="filter-service" name="service" defaultValue={service ?? ""}>
          <option value="">{t("runs.allServices")}</option>
          {services.map((item) => (
            <option key={item.key} value={item.key}>
              {item.name}
            </option>
          ))}
        </Select>
      </div>

      <Button type="submit" size="sm">
        <Filter className="h-4 w-4" aria-hidden />
        {t("runs.applyFilter")}
      </Button>

      <Link
        href="/runs"
        className="inline-flex h-9 items-center gap-1 rounded-lg px-3 text-xs font-medium text-slate-600 hover:bg-slate-100"
      >
        <RotateCcw className="h-3.5 w-3.5" aria-hidden />
        {t("runs.clearFilter")}
      </Link>
    </form>
  );
}
