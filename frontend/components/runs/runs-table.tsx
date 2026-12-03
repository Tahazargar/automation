import Link from "next/link";
import { Eye } from "lucide-react";
import type { CrawlRun } from "@/lib/api/types";
import { formatDateTime, formatDuration, formatNumber } from "@/lib/format";
import { t } from "@/lib/i18n";
import { RunStatusBadge } from "@/components/runs/run-status-badge";
import { RunTriggerBadge } from "@/components/runs/run-trigger-badge";

type RunsTableProps = {
  runs: CrawlRun[];
  showService?: boolean;
};

export function RunsTable({ runs, showService = true }: RunsTableProps) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[720px] text-sm">
        <thead>
          <tr className="border-b border-slate-200 text-xs text-slate-500">
            {showService ? (
              <th className="px-3 py-3 text-start font-medium">
                {t("runs.columnService")}
              </th>
            ) : null}
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnTrigger")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnStatus")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnItems")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnErrors")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnStarted")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("runs.columnDuration")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("common.actions")}
            </th>
          </tr>
        </thead>
        <tbody>
          {runs.map((run) => (
            <tr
              key={run.id}
              className="border-b border-slate-100 last:border-0 hover:bg-slate-50/60"
            >
              {showService ? (
                <td className="px-3 py-3">
                  <div className="font-medium text-slate-800">
                    {run.service_name}
                  </div>
                  <div className="text-xs text-slate-500" dir="ltr">
                    {run.service_key}
                  </div>
                </td>
              ) : null}
              <td className="px-3 py-3">
                <RunTriggerBadge trigger={run.trigger} />
              </td>
              <td className="px-3 py-3">
                <RunStatusBadge status={run.status} />
              </td>
              <td className="px-3 py-3">
                <div className="text-slate-800">
                  {formatNumber(run.items_found)}
                </div>
                <div className="text-xs text-slate-500">
                  {t("runs.newItems")} {formatNumber(run.items_new)} ·{" "}
                  {t("runs.updatedItems")} {formatNumber(run.items_updated)}
                </div>
              </td>
              <td className="px-3 py-3">
                <span
                  className={
                    run.errors_count > 0 ? "text-rose-600" : "text-slate-500"
                  }
                >
                  {formatNumber(run.errors_count)}
                </span>
              </td>
              <td className="px-3 py-3 text-slate-600">
                {formatDateTime(run.started_at ?? run.created_at)}
              </td>
              <td className="px-3 py-3 text-slate-600">
                {formatDuration(run.duration_ms)}
              </td>
              <td className="px-3 py-3">
                <Link
                  href={`/runs/${run.id}`}
                  className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700"
                >
                  <Eye className="h-3.5 w-3.5" aria-hidden />
                  {t("common.view")}
                </Link>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
