"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { LogOut } from "lucide-react";
import { api } from "@/lib/api/client";
import { t } from "@/lib/i18n";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";

export function LogoutButton({ className }: { className?: string }) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);

  async function handleLogout() {
    setLoading(true);

    try {
      await api.post("/auth/logout");
    } catch {
      // The session may already be gone; redirect regardless.
    }

    router.replace("/login");
    router.refresh();
  }

  return (
    <Button
      variant="ghost"
      size="sm"
      className={className}
      onClick={handleLogout}
      disabled={loading}
    >
      {loading ? <Spinner /> : <LogOut className="h-4 w-4" aria-hidden />}
      <span className="hidden sm:inline">{t("nav.logout")}</span>
    </Button>
  );
}
