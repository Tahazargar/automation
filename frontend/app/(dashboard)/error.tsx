"use client";

import { AlertTriangle } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { t } from "@/lib/i18n";

export default function DashboardError({
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  return (
    <div className="mx-auto max-w-xl py-10">
      <Card>
        <CardContent className="flex flex-col items-center gap-3 py-10 text-center">
          <span className="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-600">
            <AlertTriangle className="h-6 w-6" aria-hidden />
          </span>
          <h2 className="text-base font-semibold text-slate-900">
            {t("errors.title")}
          </h2>
          <p className="max-w-sm text-sm text-slate-500">
            {t("errors.description")}
          </p>
          <Button onClick={reset} className="mt-2">
            {t("common.retry")}
          </Button>
        </CardContent>
      </Card>
    </div>
  );
}
