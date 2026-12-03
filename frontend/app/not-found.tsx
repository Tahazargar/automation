import Link from "next/link";
import { Compass } from "lucide-react";
import { buttonVariants } from "@/components/ui/button";
import { t } from "@/lib/i18n";

export default function NotFound() {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center gap-4 px-4 text-center">
      <span className="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
        <Compass className="h-7 w-7" aria-hidden />
      </span>
      <h1 className="text-xl font-bold text-slate-900">
        {t("notFound.title")}
      </h1>
      <p className="max-w-sm text-sm text-slate-500">
        {t("notFound.description")}
      </p>
      <Link href="/dashboard" className={buttonVariants({ className: "mt-2" })}>
        {t("notFound.back")}
      </Link>
    </div>
  );
}
