import type { ReactNode } from "react";
import { Check, Radar, ShieldCheck } from "lucide-react";
import { t } from "@/lib/i18n";

export default function AuthLayout({ children }: { children: ReactNode }) {
  return (
    <div className="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
      <div className="relative hidden overflow-hidden bg-slate-950 p-10 text-white lg:flex lg:flex-col lg:justify-between">
        <div
          className="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-indigo-500/30 blur-3xl"
          aria-hidden
        />
        <div
          className="pointer-events-none absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-violet-500/20 blur-3xl"
          aria-hidden
        />

        <div className="relative flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 shadow-lg">
            <Radar className="h-5 w-5" aria-hidden />
          </div>
          <span className="text-base font-bold">{t("common.appName")}</span>
        </div>

        <div className="relative max-w-md">
          <h2 className="text-3xl leading-snug font-bold">
            {t("auth.brandTagline")}
          </h2>
          <p className="mt-4 text-sm leading-7 text-slate-300">
            {t("auth.brandDescription")}
          </p>

          <ul className="mt-8 space-y-3 text-sm text-slate-200">
            {[
              t("auth.featureEngine"),
              t("auth.featureSchedule"),
              t("auth.featureNotify"),
            ].map((feature) => (
              <li key={feature} className="flex items-center gap-2.5">
                <span className="flex h-5 w-5 items-center justify-center rounded-full bg-indigo-500/20 text-indigo-300">
                  <Check className="h-3.5 w-3.5" aria-hidden />
                </span>
                {feature}
              </li>
            ))}
          </ul>
        </div>

        <p className="relative flex items-center gap-2 text-xs text-slate-400">
          <ShieldCheck className="h-4 w-4" aria-hidden />
          {t("auth.secureNote")}
        </p>
      </div>

      <div className="flex items-center justify-center px-4 py-10 sm:px-8">
        <div className="w-full max-w-md">{children}</div>
      </div>
    </div>
  );
}
