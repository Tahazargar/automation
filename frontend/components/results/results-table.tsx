import type { CrawlItem } from "@/lib/api/types";
import { Badge } from "@/components/ui/badge";
import { formatDateTime } from "@/lib/format";
import { t } from "@/lib/i18n";

function stringValue(value: unknown): string | null {
  return typeof value === "string" && value.trim() !== "" ? value.trim() : null;
}

function primaryLabel(payload: Record<string, unknown>): string {
  const title = stringValue(payload.title);
  if (title) {
    return title;
  }

  const value = Object.values(payload).find(
    (item) =>
      typeof item === "string" ||
      typeof item === "number" ||
      typeof item === "boolean",
  );

  return value !== undefined ? String(value) : "—";
}

function secondaryLabel(payload: Record<string, unknown>): string | null {
  const parts = [
    stringValue(payload.company),
    stringValue(payload.location),
  ].filter((part): part is string => part !== null);

  return parts.length > 0 ? parts.join(" · ") : null;
}

function truncate(value: string, max = 70): string {
  return value.length > max ? `${value.slice(0, max)}…` : value;
}

export function ResultsTable({ items }: { items: CrawlItem[] }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[760px] text-sm">
        <thead>
          <tr className="border-b border-slate-200 text-xs text-slate-500">
            <th className="px-3 py-3 text-start font-medium">
              {t("results.columnService")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("results.columnKey")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("results.columnPayload")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("results.columnSource")}
            </th>
            <th className="px-3 py-3 text-start font-medium">
              {t("results.columnLastSeen")}
            </th>
          </tr>
        </thead>
        <tbody>
          {items.map((item) => {
            const secondary = secondaryLabel(item.payload);

            return (
              <tr
                key={item.id}
                className="border-b border-slate-100 last:border-0 hover:bg-slate-50/60"
              >
                <td className="px-3 py-3">
                  <span className="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                    {item.service_key}
                  </span>
                </td>
                <td className="px-3 py-3 font-medium text-slate-800" dir="ltr">
                  {truncate(item.unique_key, 40)}
                </td>
                <td className="px-3 py-3 text-slate-600">
                  <div className="font-medium text-slate-800">
                    {truncate(primaryLabel(item.payload))}
                  </div>
                  {secondary ? (
                    <div className="mt-1 text-xs text-slate-500">
                      {truncate(secondary)}
                    </div>
                  ) : null}
                  {item.payload.remote === true ||
                  item.payload.easy_apply === true ? (
                    <div className="mt-1.5 flex flex-wrap gap-1">
                      {item.payload.remote === true ? (
                        <Badge variant="success">{t("results.remote")}</Badge>
                      ) : null}
                      {item.payload.easy_apply === true ? (
                        <Badge>{t("results.easyApply")}</Badge>
                      ) : null}
                    </div>
                  ) : null}
                </td>
                <td className="px-3 py-3">
                  {item.source_url ? (
                    <a
                      href={item.source_url}
                      target="_blank"
                      rel="noreferrer"
                      className="text-xs text-indigo-600 hover:text-indigo-700"
                      dir="ltr"
                    >
                      {truncate(item.source_url, 40)}
                    </a>
                  ) : (
                    <span className="text-xs text-slate-400">
                      {t("results.noSource")}
                    </span>
                  )}
                </td>
                <td className="px-3 py-3 text-slate-600">
                  {formatDateTime(item.last_seen_at)}
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}
