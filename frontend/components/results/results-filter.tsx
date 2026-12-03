import Link from "next/link";
import { Filter, RotateCcw } from "lucide-react";
import type { CrawlService } from "@/lib/api/types";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Select } from "@/components/ui/select";
import { t } from "@/lib/i18n";

type ResultsFilterProps = {
  services: CrawlService[];
  service?: string;
  q?: string;
};

export function ResultsFilter({ services, service, q }: ResultsFilterProps) {
  return (
    <form
      method="get"
      action="/results"
      className="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4"
    >
      <div className="min-w-48">
        <label
          htmlFor="results-service"
          className="mb-1 block text-xs font-medium text-slate-500"
        >
          {t("results.columnService")}
        </label>
        <Select
          id="results-service"
          name="service"
          defaultValue={service ?? ""}
        >
          <option value="">{t("results.allServices")}</option>
          {services.map((item) => (
            <option key={item.key} value={item.key}>
              {item.name}
            </option>
          ))}
        </Select>
      </div>

      <div className="min-w-56 flex-1">
        <label
          htmlFor="results-q"
          className="mb-1 block text-xs font-medium text-slate-500"
        >
          {t("common.search")}
        </label>
        <Input
          id="results-q"
          name="q"
          defaultValue={q ?? ""}
          placeholder={t("results.searchPlaceholder")}
        />
      </div>

      <Button type="submit" size="sm">
        <Filter className="h-4 w-4" aria-hidden />
        {t("results.applyFilter")}
      </Button>

      <Link
        href="/results"
        className="inline-flex h-9 items-center gap-1 rounded-lg px-3 text-xs font-medium text-slate-600 hover:bg-slate-100"
      >
        <RotateCcw className="h-3.5 w-3.5" aria-hidden />
        {t("results.clearFilter")}
      </Link>
    </form>
  );
}
