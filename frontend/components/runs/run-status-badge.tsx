import type { CrawlRunStatus } from "@/lib/api/types";
import { Badge, type BadgeProps } from "@/components/ui/badge";
import { t } from "@/lib/i18n";
import { runStatusTranslation } from "@/lib/runs";

const variants: Record<CrawlRunStatus, BadgeProps["variant"]> = {
  pending: "warning",
  running: "default",
  completed: "success",
  failed: "danger",
  aborted: "neutral",
};

export function RunStatusBadge({ status }: { status: CrawlRunStatus }) {
  return (
    <Badge variant={variants[status]}>{t(runStatusTranslation[status])}</Badge>
  );
}
