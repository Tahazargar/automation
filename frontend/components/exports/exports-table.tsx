import { Download } from "lucide-react";
import type { Export } from "@/lib/api/types";
import { ExportStatusBadge } from "@/components/exports/export-status-badge";
import { formatDateTime, formatNumber } from "@/lib/format";
import { t } from "@/lib/i18n";

type ExportsTableProps = {
  exports: Export[];
  apiBaseUrl: string;
};

export function ExportsTable({ exports, apiBaseUrl }: ExportsTableProps) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[680px] text-sm">
        <thead>
          <tr className="border-b border-slate-200 text-xs text-slate-500">
            <th className="px-3 py-3 text-start font-medium">
              {t("exports.columnFormat")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("exports.columnStatus")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("exports.columnRows")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("exports.columnCreated")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("common.actions")}
            </th>
          </tr>
        </thead>
        <tbody>
          {exports.map((item) => (
            <tr
              key={item.id}
              className="border-b border-slate-100 last:border-0 hover:bg-slate-50/60"
            >
              <td className="px-3 py-3 font-medium text-slate-800" dir="ltr">
                {item.format.toUpperCase()}
              </td>
              <td className="px-3 py-3">
                <ExportStatusBadge status={item.status} />
              </td>
              <td className="px-3 py-3 text-slate-600">
                {formatNumber(item.rows_count)}
              </td>
              <td className="px-3 py-3 text-slate-600">
                {formatDateTime(item.created_at)}
              </td>
              <td className="px-3 py-3">
                {item.download_url ? (
                  <a
                    href={`${apiBaseUrl}${item.download_url}`}
                    className="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700"
                  >
                    <Download className="h-3.5 w-3.5" aria-hidden />
                    {t("exports.download")}
                  </a>
                ) : (
                  <span className="text-xs text-slate-400">
                    {item.status === "failed"
                      ? (item.error_message ?? t("exports.failed"))
                      : t("exports.notReady")}
                  </span>
                )}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
