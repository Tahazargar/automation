import type { CrawlTrigger } from "@/lib/api/types";
import { Badge } from "@/components/ui/badge";
import { t } from "@/lib/i18n";
import { runTriggerTranslation } from "@/lib/runs";

export function RunTriggerBadge({ trigger }: { trigger: CrawlTrigger }) {
  return <Badge variant="neutral">{t(runTriggerTranslation[trigger])}</Badge>;
}
