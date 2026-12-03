"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { FileSpreadsheet, FileText } from "lucide-react";
import { api, ApiError } from "@/lib/api/client";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { t } from "@/lib/i18n";

type ExportButtonsProps = {
  service?: string;
  q?: string;
};

export function ExportButtons({ service, q }: ExportButtonsProps) {
  const router = useRouter();
  const [loading, setLoading] = useState<"csv" | "xlsx" | null>(null);
  const [error, setError] = useState<string | null>(null);

  async function create(format: "csv" | "xlsx") {
    setLoading(format);
    setError(null);

    try {
      await api.post("/exports", { format, service, q });
      router.push("/exports");
    } catch (err) {
      setError(
        err instanceof ApiError && err.code === "NETWORK_ERROR"
          ? t("errors.network")
          : t("results.exportFailed"),
      );
      setLoading(null);
    }
  }

  return (
    <div className="flex flex-col items-end gap-2">
      <div className="flex gap-2">
        <Button
          size="sm"
          variant="outline"
          onClick={() => create("csv")}
          disabled={loading !== null}
        >
          {loading === "csv" ? (
            <Spinner />
          ) : (
            <FileText className="h-4 w-4" aria-hidden />
          )}
          {t("results.exportCsv")}
        </Button>
        <Button
          size="sm"
          variant="outline"
          onClick={() => create("xlsx")}
          disabled={loading !== null}
        >
          {loading === "xlsx" ? (
            <Spinner />
          ) : (
            <FileSpreadsheet className="h-4 w-4" aria-hidden />
          )}
          {t("results.exportXlsx")}
        </Button>
      </div>
      {error ? <p className="text-xs text-rose-600">{error}</p> : null}
    </div>
  );
}
