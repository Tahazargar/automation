import Link from "next/link";
import {
  ArrowLeft,
  Boxes,
  History,
  Settings2,
  Sparkles,
  TrendingUp,
} from "lucide-react";
import { PageHeader } from "@/components/layout/page-header";
import { StatCard } from "@/components/dashboard/stat-card";
import { RunsTable } from "@/components/runs/runs-table";
import { buttonVariants } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { EmptyState } from "@/components/ui/empty-state";
import { serverApiGet } from "@/lib/api/server";
import type { CrawlRun, DashboardStats } from "@/lib/api/types";
import { getCurrentUser } from "@/lib/auth";
import { formatNumber, formatPercent } from "@/lib/format";
import { t } from "@/lib/i18n";

const quickActions = [
  {
    href: "/services",
    title: t("dashboard.quickServices"),
    hint: t("dashboard.quickServicesHint"),
    icon: Boxes,
  },
  {
    href: "/runs",
    title: t("dashboard.quickRuns"),
    hint: t("dashboard.quickRunsHint"),
    icon: History,
  },
  {
    href: "/settings",
    title: t("dashboard.quickSettings"),
    hint: t("dashboard.quickSettingsHint"),
    icon: Settings2,
  },
] as const;

export default async function DashboardPage() {
  const [user, statsResult, recentResult] = await Promise.all([
    getCurrentUser(),
    serverApiGet<DashboardStats>("/dashboard/stats"),
    serverApiGet<CrawlRun[]>("/runs?per_page=5"),
  ]);

  const stats = statsResult.data;
  const recentRuns = recentResult.data;
  const firstName = user?.name.trim().split(" ")[0] ?? "";

  return (
    <div className="mx-auto max-w-6xl space-y-6">
      <PageHeader
        title={t("dashboard.title")}
        subtitle={
          firstName
            ? `${t("dashboard.welcome")}، ${firstName}`
            : t("dashboard.subtitle")
        }
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label={t("dashboard.stats.services")}
          value={formatNumber(stats.services_enabled)}
          icon={Boxes}
          tone="indigo"
        />
        <StatCard
          label={t("dashboard.stats.runs")}
          value={formatNumber(stats.runs_today)}
          icon={History}
          tone="slate"
        />
        <StatCard
          label={t("dashboard.stats.newResults")}
          value={formatNumber(stats.items_new_total)}
          icon={Sparkles}
          tone="emerald"
        />
        <StatCard
          label={t("dashboard.stats.successRate")}
          value={formatPercent(stats.success_rate)}
          icon={TrendingUp}
          tone="amber"
        />
      </div>

      <div className="grid gap-4 xl:grid-cols-3">
        <Card className="xl:col-span-2">
          <CardHeader className="flex flex-row items-start justify-between gap-3">
            <div>
              <CardTitle>{t("dashboard.recentRuns")}</CardTitle>
              <CardDescription>{t("runs.subtitle")}</CardDescription>
            </div>
            <Link
              href="/runs"
              className="text-xs font-medium text-indigo-600 hover:text-indigo-700"
            >
              {t("common.view")}
            </Link>
          </CardHeader>
          <CardContent>
            {recentRuns.length === 0 ? (
              <EmptyState
                icon={History}
                title={t("dashboard.recentRunsEmpty")}
                description={t("dashboard.recentRunsEmptyHint")}
                action={
                  <Link
                    href="/services"
                    className={buttonVariants({
                      variant: "outline",
                      size: "sm",
                    })}
                  >
                    {t("dashboard.quickServices")}
                  </Link>
                }
              />
            ) : (
              <RunsTable runs={recentRuns} />
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>{t("dashboard.quickActions")}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            {quickActions.map((action) => (
              <Link
                key={action.href}
                href={action.href}
                className="group flex items-center gap-3 rounded-lg border border-slate-200 p-3 transition-colors hover:border-indigo-200 hover:bg-indigo-50/50"
              >
                <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600 group-hover:bg-indigo-100 group-hover:text-indigo-700">
                  <action.icon className="h-4.5 w-4.5" aria-hidden />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block text-sm font-medium text-slate-800">
                    {action.title}
                  </span>
                  <span className="block truncate text-xs text-slate-500">
                    {action.hint}
                  </span>
                </span>
                <ArrowLeft
                  className="h-4 w-4 shrink-0 text-slate-400 group-hover:text-indigo-600"
                  aria-hidden
                />
              </Link>
            ))}
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
