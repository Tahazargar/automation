"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Play } from "lucide-react";
import { api, ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { t } from "@/lib/i18n";

type StartRunButtonProps = {
  serviceKey: string;
};

type Message = {
  tone: "success" | "error";
  text: string;
};

export function StartRunButton({ serviceKey }: StartRunButtonProps) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState<Message | null>(null);

  async function handleStart() {
    setLoading(true);
    setMessage(null);

    try {
      await api.post(`/services/${encodeURIComponent(serviceKey)}/runs`);
      setMessage({ tone: "success", text: t("services.runQueued") });
      router.refresh();
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) {
        setMessage({ tone: "error", text: t("services.runConflict") });
      } else if (error instanceof ApiError && error.code === "NETWORK_ERROR") {
        setMessage({ tone: "error", text: t("errors.network") });
      } else {
        setMessage({ tone: "error", text: t("services.runFailed") });
      }
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="flex flex-col items-start gap-2">
      <Button size="sm" onClick={handleStart} disabled={loading}>
        {loading ? <Spinner /> : <Play className="h-4 w-4" aria-hidden />}
        {t("services.runNow")}
      </Button>
      {message ? (
        <p
          className={
            message.tone === "success"
              ? "text-xs text-emerald-600"
              : "text-xs text-rose-600"
          }
        >
          {message.text}
        </p>
      ) : null}
    </div>
  );
}
