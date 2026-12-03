import type { Metadata } from "next";
import { PageHeader } from "@/components/layout/page-header";
import { LogoutButton } from "@/components/layout/logout-button";
import { Badge } from "@/components/ui/badge";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { requireUser } from "@/lib/auth";
import { formatDate } from "@/lib/format";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: t("profile.title"),
};

export default async function ProfilePage() {
  const user = await requireUser();

  return (
    <div className="mx-auto max-w-4xl space-y-4">
      <PageHeader title={t("profile.title")} subtitle={t("profile.subtitle")} />

      <Card>
        <CardHeader>
          <CardTitle>{t("profile.accountInfo")}</CardTitle>
        </CardHeader>
        <CardContent className="space-y-5">
          <div className="flex items-center gap-4">
            <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xl font-bold text-white">
              {user.name.trim().charAt(0)}
            </div>
            <div>
              <p className="text-base font-semibold text-slate-900">
                {user.name}
              </p>
              <p className="text-sm text-slate-500" dir="ltr">
                {user.email}
              </p>
            </div>
            <Badge variant="success" className="ms-auto">
              {t("settings.connected")}
            </Badge>
          </div>

          <dl className="grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-3">
            <div>
              <dt className="text-xs text-slate-500">{t("profile.name")}</dt>
              <dd className="mt-1 text-sm font-medium text-slate-800">
                {user.name}
              </dd>
            </div>
            <div>
              <dt className="text-xs text-slate-500">{t("profile.email")}</dt>
              <dd className="mt-1 text-sm font-medium text-slate-800" dir="ltr">
                {user.email}
              </dd>
            </div>
            <div>
              <dt className="text-xs text-slate-500">
                {t("profile.memberSince")}
              </dt>
              <dd className="mt-1 text-sm font-medium text-slate-800">
                {formatDate(user.created_at)}
              </dd>
            </div>
          </dl>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{t("profile.sessionTitle")}</CardTitle>
          <CardDescription>{t("profile.sessionDescription")}</CardDescription>
        </CardHeader>
        <CardContent>
          <LogoutButton />
        </CardContent>
      </Card>
    </div>
  );
}
