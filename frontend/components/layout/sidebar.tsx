"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  Boxes,
  Download,
  History,
  LayoutDashboard,
  Radar,
  Settings,
  Table2,
  UserRound,
  X,
} from "lucide-react";
import { t } from "@/lib/i18n";
import { cn } from "@/lib/utils";

const navItems = [
  { href: "/dashboard", label: t("nav.dashboard"), icon: LayoutDashboard },
  { href: "/services", label: t("nav.services"), icon: Boxes },
  { href: "/runs", label: t("nav.runs"), icon: History },
  { href: "/results", label: t("nav.results"), icon: Table2 },
  { href: "/exports", label: t("nav.exports"), icon: Download },
  { href: "/settings", label: t("nav.settings"), icon: Settings },
  { href: "/profile", label: t("nav.profile"), icon: UserRound },
] as const;

type SidebarProps = {
  open: boolean;
  onClose: () => void;
};

export function Sidebar({ open, onClose }: SidebarProps) {
  const pathname = usePathname();

  return (
    <>
      {open ? (
        <div
          className="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden"
          onClick={onClose}
          aria-hidden
        />
      ) : null}

      <aside
        className={cn(
          "fixed inset-y-0 right-0 z-50 flex w-64 shrink-0 flex-col border-l border-slate-200 bg-white transition-transform duration-200 lg:static lg:z-auto lg:translate-x-0",
          open ? "translate-x-0" : "translate-x-full lg:translate-x-0",
        )}
      >
        <div className="flex h-16 items-center gap-3 border-b border-slate-100 px-5">
          <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-sm">
            <Radar className="h-5 w-5" aria-hidden />
          </div>
          <div className="leading-tight">
            <p className="text-sm font-bold text-slate-900">
              {t("common.appName")}
            </p>
            <p className="text-[11px] text-slate-500">
              {t("common.version")} ۱
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="ms-auto rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
            aria-label={t("nav.closeMenu")}
          >
            <X className="h-5 w-5" aria-hidden />
          </button>
        </div>

        <nav
          className="flex-1 scrollbar-thin space-y-1 overflow-y-auto px-3 py-4"
          aria-label={t("nav.primary")}
        >
          {navItems.map((item) => {
            const isActive =
              pathname === item.href || pathname.startsWith(`${item.href}/`);

            return (
              <Link
                key={item.href}
                href={item.href}
                onClick={onClose}
                className={cn(
                  "flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors",
                  isActive
                    ? "bg-indigo-50 text-indigo-700"
                    : "text-slate-600 hover:bg-slate-50 hover:text-slate-900",
                )}
                aria-current={isActive ? "page" : undefined}
              >
                <item.icon className="h-5 w-5" aria-hidden />
                {item.label}
              </Link>
            );
          })}
        </nav>

        <div className="border-t border-slate-100 p-4">
          <div className="rounded-lg bg-slate-50 px-3 py-2.5 text-xs leading-5 text-slate-500">
            {t("common.footerNote")}
          </div>
        </div>
      </aside>
    </>
  );
}
