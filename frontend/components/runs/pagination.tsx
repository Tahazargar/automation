import Link from "next/link";
import { ChevronLeft, ChevronRight } from "lucide-react";
import type { PaginationMeta } from "@/lib/api/types";
import { buttonVariants } from "@/components/ui/button";
import { formatNumber } from "@/lib/format";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";

type PaginationProps = {
  meta: PaginationMeta;
  basePath: string;
  query: Record<string, string | undefined>;
};

export function Pagination({ meta, basePath, query }: PaginationProps) {
  if (meta.last_page <= 1) {
    return null;
  }

  const href = (page: number) => {
    const params = new URLSearchParams();
    for (const [key, value] of Object.entries(query)) {
      if (value) {
        params.set(key, value);
      }
    }
    params.set("page", String(page));
    return `${basePath}?${params.toString()}`;
  };

  const hasPrev = meta.current_page > 1;
  const hasNext = meta.current_page < meta.last_page;
  const buttonClass = buttonVariants({ variant: "outline", size: "sm" });

  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4">
      <p className="text-xs text-slate-500">
        {t("common.page")} {formatNumber(meta.current_page)} {t("common.of")}{" "}
        {formatNumber(meta.last_page)}
      </p>
      <div className="flex items-center gap-2">
        {hasPrev ? (
          <Link href={href(meta.current_page - 1)} className={buttonClass}>
            <ChevronRight className="h-4 w-4" aria-hidden />
            {t("common.previous")}
          </Link>
        ) : (
          <span className={cn(buttonClass, "pointer-events-none opacity-50")}>
            <ChevronRight className="h-4 w-4" aria-hidden />
            {t("common.previous")}
          </span>
        )}
        {hasNext ? (
          <Link href={href(meta.current_page + 1)} className={buttonClass}>
            {t("common.next")}
            <ChevronLeft className="h-4 w-4" aria-hidden />
          </Link>
        ) : (
          <span className={cn(buttonClass, "pointer-events-none opacity-50")}>
            {t("common.next")}
            <ChevronLeft className="h-4 w-4" aria-hidden />
          </span>
        )}
      </div>
    </div>
  );
}
