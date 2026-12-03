import type { Metadata } from "next";
import Link from "next/link";
import { CalendarClock, Download } from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { NotificationSettingsForm } from "@/components/settings/notification-settings-form";
import { Badge } from "@/components/ui/badge";
import { buttonVariants } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { serverApiGet } from "@/lib/api/server";
import type { NotificationSetting } from "@/lib/api/types";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("settings.title"),
};

export default async function SettingsPage() {
  const { data: settings } = await serverApiGet<NotificationSetting[]>(
    "/notification-settings",
  );

  return (
    <div className="mx-auto max-w-4xl space-y-4">
      <PageHeader
        title={t("settings.title")}
        subtitle={t("settings.subtitle")}
      />

      <Card>
        <CardHeader>
          <CardTitle>{t("settings.notificationsTitle")}</CardTitle>
          <CardDescription>
            {t("settings.notificationsDescription")}
          </CardDescription>
        </CardHeader>
        <CardContent>
          <NotificationSettingsForm initialSettings={settings} />
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{t("settings.exportsTitle")}</CardTitle>
          <CardDescription>{t("settings.exportsDescription")}</CardDescription>
        </CardHeader>
        <CardContent>
          <Link
            href="/exports"
            className={buttonVariants({ variant: "outline", size: "sm" })}
          >
            <Download className="h-4 w-4" aria-hidden />
            {t("settings.viewExports")}
          </Link>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{t("settings.scheduleTitle")}</CardTitle>
          <CardDescription>{t("settings.scheduleDescription")}</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="flex items-center gap-3 rounded-lg border border-slate-200 p-3">
            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
              <CalendarClock className="h-4.5 w-4.5" aria-hidden />
            </span>
            <p className="flex-1 text-sm text-slate-600">
              {t("settings.scheduleDescription")}
            </p>
            <Badge variant="neutral">{t("common.soon")}</Badge>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
