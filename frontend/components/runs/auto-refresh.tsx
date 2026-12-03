"use client";

import { useRouter } from "next/navigation";
import { useEffect } from "react";
import { RefreshCw } from "lucide-react";
import { t } from "@/lib/i18n";

export function AutoRefresh({ enabled }: { enabled: boolean }) {
  const router = useRouter();

  useEffect(() => {
    if (!enabled) {
      return;
    }

    const interval = setInterval(() => router.refresh(), 5000);

    return () => clearInterval(interval);
  }, [enabled, router]);

  if (!enabled) {
    return null;
  }

  return (
    <span className="inline-flex items-center gap-1 text-xs text-slate-500">
      <RefreshCw className="h-3.5 w-3.5 animate-spin" aria-hidden />
      {t("runs.autoRefresh")}
    </span>
  );
}
