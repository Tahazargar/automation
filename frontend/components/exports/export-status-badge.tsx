import type { ExportStatus } from "@/lib/api/types";
import { Badge, type BadgeProps } from "@/components/ui/badge";
import { exportStatusTranslation } from "@/lib/exports";
import { t } from "@/lib/i18n";

const variants: Record<ExportStatus, BadgeProps["variant"]> = {
  pending: "warning",
  processing: "default",
  completed: "success",
  failed: "danger",
};

export function ExportStatusBadge({ status }: { status: ExportStatus }) {
  return (
    <Badge variant={variants[status]}>
      {t(exportStatusTranslation[status])}
    </Badge>
  );
}
