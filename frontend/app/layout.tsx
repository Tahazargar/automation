import type { Metadata } from "next";
import "@fontsource-variable/vazirmatn";
import "./globals.css";
import { t } from "@/lib/i18n";

export const metadata: Metadata = {
  title: {
    default: t("common.appName"),
    template: `%s | ${t("common.appName")}`,
  },
  description: t("common.appDescription"),
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="fa" dir="rtl" className="h-full">
      <body className="min-h-full">{children}</body>
    </html>
  );
}
