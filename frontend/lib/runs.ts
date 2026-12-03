import type { CrawlRunStatus, CrawlTrigger } from "@/lib/api/types";
import type { TranslationKey } from "@/lib/i18n";

export const runStatuses: readonly CrawlRunStatus[] = [
  "pending",
  "running",
  "completed",
  "failed",
  "aborted",
];

export const runStatusTranslation: Record<CrawlRunStatus, TranslationKey> = {
  pending: "status.pending",
  running: "status.running",
  completed: "status.completed",
  failed: "status.failed",
  aborted: "status.aborted",
};

export const runTriggerTranslation: Record<CrawlTrigger, TranslationKey> = {
  manual: "runs.triggerManual",
  scheduled: "runs.triggerScheduled",
};
