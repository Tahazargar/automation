import type { LucideIcon } from "lucide-react";
import type { ReactNode } from "react";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent } from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { t } from "@/lib/i18n";

type PhasePlaceholderProps = {
  icon: LucideIcon;
  title: string;
  description: string;
  action?: ReactNode;
};

export function PhasePlaceholder({
  icon,
  title,
  description,
  action,
}: PhasePlaceholderProps) {
  return (
    <Card>
      <CardContent>
        <div className="mb-3 flex justify-end">
          <Badge variant="neutral">{t("common.soon")}</Badge>
        </div>
        <EmptyState
          icon={icon}
          title={title}
          description={description}
          action={action}
        />
        <p className="mt-4 text-center text-xs text-slate-400">
          {t("common.phaseNotice")}
        </p>
      </CardContent>
    </Card>
  );
}
