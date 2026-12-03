"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { api, ApiError } from "@/lib/api/client";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select } from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";
import type { CrawlService } from "@/lib/api/types";
import { t } from "@/lib/i18n";

type ServiceSettingsFormProps = {
  service: CrawlService;
};

type Message = {
  tone: "success" | "error";
  text: string;
};

function readString(value: unknown, fallback = ""): string {
  return typeof value === "string" ? value : fallback;
}

function readNumber(value: unknown, fallback: number): number {
  return typeof value === "number" && Number.isFinite(value) ? value : fallback;
}

function readBoolean(value: unknown, fallback: boolean): boolean {
  return typeof value === "boolean" ? value : fallback;
}

function readKeywords(value: unknown): string {
  return Array.isArray(value)
    ? value
        .filter((item): item is string => typeof item === "string")
        .join(", ")
    : "";
}

function readLines(value: unknown): string {
  return Array.isArray(value)
    ? value
        .filter((item): item is string => typeof item === "string")
        .join("\n")
    : "";
}

const workplaceOptions = ["any", "remote", "hybrid", "onsite"] as const;
type Workplace = (typeof workplaceOptions)[number];

function readWorkplace(value: unknown): Workplace {
  return workplaceOptions.includes(value as Workplace)
    ? (value as Workplace)
    : "any";
}

export function ServiceSettingsForm({ service }: ServiceSettingsFormProps) {
  const router = useRouter();
  const settings = service.settings;
  const isLinkedIn = service.key === "linkedin-jobs";

  const [enabled, setEnabled] = useState(service.enabled);
  const [schedule, setSchedule] = useState(service.schedule ?? "");
  const [driver, setDriver] = useState(service.driver);

  const [keywords, setKeywords] = useState(readKeywords(settings.keywords));
  const [location, setLocation] = useState(readString(settings.location));
  const [workplace, setWorkplace] = useState<Workplace>(
    readWorkplace(settings.workplace),
  );
  const [easyApplyOnly, setEasyApplyOnly] = useState(
    readBoolean(settings.easy_apply_only, false),
  );
  const [fetchDetails, setFetchDetails] = useState(
    readBoolean(settings.fetch_details, true),
  );
  const [maxDetails, setMaxDetails] = useState(
    readNumber(settings.max_details, 10),
  );
  const [detailDelay, setDetailDelay] = useState(
    readNumber(settings.detail_delay_ms, 5000),
  );
  const [detailRefreshDays, setDetailRefreshDays] = useState(
    readNumber(settings.detail_refresh_days, 14),
  );
  const [pages, setPages] = useState(readNumber(settings.pages, 1));
  const [geoId, setGeoId] = useState(readString(settings.geo_id));
  const [distance, setDistance] = useState(readString(settings.distance));
  const [postedWithin, setPostedWithin] = useState(
    readString(settings.posted_within),
  );
  const [detailDriver, setDetailDriver] = useState(
    readString(settings.detail_driver),
  );
  const [urls, setUrls] = useState(readLines(settings.urls));

  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState<Message | null>(null);

  async function handleSave() {
    setSaving(true);
    setMessage(null);

    const payload: Record<string, unknown> = {
      enabled,
      schedule: schedule.trim() === "" ? null : schedule.trim(),
      driver,
    };

    if (isLinkedIn) {
      const keywordList = keywords
        .split(",")
        .map((item) => item.trim())
        .filter((item) => item.length > 0);
      const urlList = urls
        .split("\n")
        .map((item) => item.trim())
        .filter((item) => item.length > 0);

      payload.settings = {
        keywords: keywordList.length > 0 ? keywordList : null,
        location: location.trim() === "" ? null : location.trim(),
        workplace: workplace === "any" ? null : workplace,
        easy_apply_only: easyApplyOnly,
        fetch_details: fetchDetails,
        max_details: maxDetails,
        detail_delay_ms: detailDelay,
        detail_refresh_days: detailRefreshDays,
        pages,
        geo_id: geoId.trim() === "" ? null : geoId.trim(),
        distance: distance.trim() === "" ? null : distance.trim(),
        posted_within: postedWithin === "" ? null : postedWithin,
        detail_driver: detailDriver === "" ? null : detailDriver,
        urls: urlList.length > 0 ? urlList : null,
      };
    }

    try {
      await api.put(`/services/${encodeURIComponent(service.key)}`, payload);
      setMessage({ tone: "success", text: t("services.saved") });
      router.refresh();
    } catch (error) {
      setMessage({
        tone: "error",
        text:
          error instanceof ApiError && error.code === "NETWORK_ERROR"
            ? t("errors.network")
            : t("services.saveFailed"),
      });
    } finally {
      setSaving(false);
    }
  }

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader>
          <CardTitle>{t("services.settingsTitle")}</CardTitle>
          <CardDescription>{t("services.settingsSubtitle")}</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4">
          <label className="flex items-center gap-2 text-sm text-slate-700">
            <input
              type="checkbox"
              className="h-4 w-4 rounded border-slate-300 text-indigo-600"
              checked={enabled}
              onChange={(event) => setEnabled(event.target.checked)}
            />
            {t("services.enabledLabel")}
          </label>

          <div>
            <Label htmlFor="service-schedule">
              {t("services.scheduleLabel")}
            </Label>
            <Input
              id="service-schedule"
              dir="ltr"
              placeholder="0 */12 * * *"
              value={schedule}
              onChange={(event) => setSchedule(event.target.value)}
            />
            <p className="mt-1 text-xs text-slate-500">
              {t("services.scheduleHint")}
            </p>
          </div>

          <div>
            <Label htmlFor="service-driver">{t("services.driverLabel")}</Label>
            <Select
              id="service-driver"
              value={driver}
              onChange={(event) => setDriver(event.target.value)}
            >
              <option value="http">{t("services.driverHttp")}</option>
              <option value="browser">{t("services.driverBrowser")}</option>
            </Select>
          </div>
        </CardContent>
      </Card>

      {isLinkedIn ? (
        <Card>
          <CardHeader>
            <CardTitle>{t("services.linkedinTitle")}</CardTitle>
            <CardDescription>
              {t("services.linkedinDescription")}
            </CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            <div>
              <Label htmlFor="li-keywords">{t("services.keywords")}</Label>
              <Input
                id="li-keywords"
                dir="ltr"
                placeholder="php developer, laravel"
                value={keywords}
                onChange={(event) => setKeywords(event.target.value)}
              />
              <p className="mt-1 text-xs text-slate-500">
                {t("services.keywordsHint")}
              </p>
            </div>

            <div>
              <Label htmlFor="li-location">{t("services.location")}</Label>
              <Input
                id="li-location"
                dir="ltr"
                placeholder="United States"
                value={location}
                onChange={(event) => setLocation(event.target.value)}
              />
              <p className="mt-1 text-xs text-slate-500">
                {t("services.locationHint")}
              </p>
            </div>

            <div>
              <Label htmlFor="li-pages">{t("services.pages")}</Label>
              <Input
                id="li-pages"
                type="number"
                min={1}
                max={40}
                dir="ltr"
                value={pages}
                onChange={(event) =>
                  setPages(Number.parseInt(event.target.value, 10) || 1)
                }
              />
              <p className="mt-1 text-xs text-slate-500">
                {t("services.pagesHint")}
              </p>
            </div>

            <div>
              <Label htmlFor="li-workplace">{t("services.workplace")}</Label>
              <Select
                id="li-workplace"
                value={workplace}
                onChange={(event) =>
                  setWorkplace(event.target.value as Workplace)
                }
              >
                <option value="any">{t("services.workplaceAny")}</option>
                <option value="remote">{t("services.workplaceRemote")}</option>
                <option value="hybrid">{t("services.workplaceHybrid")}</option>
                <option value="onsite">{t("services.workplaceOnsite")}</option>
              </Select>
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
              <div>
                <Label htmlFor="li-geo-id">{t("services.geoId")}</Label>
                <Input
                  id="li-geo-id"
                  dir="ltr"
                  placeholder="103644278"
                  value={geoId}
                  onChange={(event) => setGeoId(event.target.value)}
                />
              </div>
              <div>
                <Label htmlFor="li-distance">{t("services.distance")}</Label>
                <Input
                  id="li-distance"
                  dir="ltr"
                  placeholder="25"
                  value={distance}
                  onChange={(event) => setDistance(event.target.value)}
                />
              </div>
              <div>
                <Label htmlFor="li-posted-within">
                  {t("services.postedWithin")}
                </Label>
                <Select
                  id="li-posted-within"
                  value={postedWithin}
                  onChange={(event) => setPostedWithin(event.target.value)}
                >
                  <option value="">{t("services.postedAny")}</option>
                  <option value="r86400">{t("services.posted24h")}</option>
                  <option value="r604800">{t("services.postedWeek")}</option>
                  <option value="r2592000">{t("services.postedMonth")}</option>
                </Select>
              </div>
            </div>
            <p className="text-xs text-slate-500">
              {t("services.geoIdHint")} {t("services.distanceHint")}
            </p>

            <label className="flex items-start gap-2 text-sm text-slate-700">
              <input
                type="checkbox"
                className="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600"
                checked={easyApplyOnly}
                onChange={(event) => setEasyApplyOnly(event.target.checked)}
              />
              <span>
                {t("services.easyApplyOnly")}
                <span className="mt-0.5 block text-xs text-slate-500">
                  {t("services.easyApplyHint")}
                </span>
              </span>
            </label>

            <label className="flex items-start gap-2 text-sm text-slate-700">
              <input
                type="checkbox"
                className="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600"
                checked={fetchDetails}
                onChange={(event) => setFetchDetails(event.target.checked)}
              />
              <span>
                {t("services.fetchDetails")}
                <span className="mt-0.5 block text-xs text-slate-500">
                  {t("services.fetchDetailsHint")}
                </span>
              </span>
            </label>

            <div className="grid gap-4 sm:grid-cols-3">
              <div>
                <Label htmlFor="li-max-details">
                  {t("services.maxDetails")}
                </Label>
                <Input
                  id="li-max-details"
                  type="number"
                  min={0}
                  max={50}
                  dir="ltr"
                  value={maxDetails}
                  onChange={(event) =>
                    setMaxDetails(Number.parseInt(event.target.value, 10) || 0)
                  }
                  disabled={!fetchDetails}
                />
              </div>
              <div>
                <Label htmlFor="li-detail-delay">
                  {t("services.detailDelay")}
                </Label>
                <Input
                  id="li-detail-delay"
                  type="number"
                  min={1000}
                  step={500}
                  dir="ltr"
                  value={detailDelay}
                  onChange={(event) =>
                    setDetailDelay(Number.parseInt(event.target.value, 10) || 0)
                  }
                  disabled={!fetchDetails}
                />
              </div>
              <div>
                <Label htmlFor="li-refresh-days">
                  {t("services.detailRefreshDays")}
                </Label>
                <Input
                  id="li-refresh-days"
                  type="number"
                  min={1}
                  dir="ltr"
                  value={detailRefreshDays}
                  onChange={(event) =>
                    setDetailRefreshDays(
                      Number.parseInt(event.target.value, 10) || 1,
                    )
                  }
                  disabled={!fetchDetails}
                />
              </div>
            </div>
            <p className="text-xs text-slate-500">
              {t("services.maxDetailsHint")} {t("services.detailDelayHint")}{" "}
              {t("services.detailRefreshDaysHint")}
            </p>

            <div>
              <Label htmlFor="li-detail-driver">
                {t("services.detailDriver")}
              </Label>
              <Select
                id="li-detail-driver"
                value={detailDriver}
                onChange={(event) => setDetailDriver(event.target.value)}
              >
                <option value="">{t("services.detailDriverInherit")}</option>
                <option value="http">{t("services.driverHttp")}</option>
                <option value="browser">{t("services.driverBrowser")}</option>
              </Select>
            </div>

            <div>
              <Label htmlFor="li-urls">{t("services.urls")}</Label>
              <textarea
                id="li-urls"
                dir="ltr"
                rows={3}
                placeholder="https://www.linkedin.com/jobs/view/3812345678/"
                value={urls}
                onChange={(event) => setUrls(event.target.value)}
                className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
              />
              <p className="mt-1 text-xs text-slate-500">
                {t("services.urlsHint")}
              </p>
            </div>
          </CardContent>
        </Card>
      ) : null}

      {message ? (
        <Alert variant={message.tone === "success" ? "success" : "error"}>
          {message.text}
        </Alert>
      ) : null}

      <Button onClick={handleSave} disabled={saving}>
        {saving ? <Spinner /> : null}
        {t("services.save")}
      </Button>
    </div>
  );
}
