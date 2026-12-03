import type { ExportStatus } from "@/lib/api/types";
import type { TranslationKey } from "@/lib/i18n";

export const exportStatusTranslation: Record<ExportStatus, TranslationKey> = {
  pending: "status.pending",
  processing: "status.processing",
  completed: "status.completed",
  failed: "status.failed",
};
