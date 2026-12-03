"use client";

import { useState } from "react";
import { Mail, Send } from "lucide-react";
import { api, ApiError } from "@/lib/api/client";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import type { NotificationSetting } from "@/lib/api/types";
import { t } from "@/lib/i18n";

type NotificationSettingsFormProps = {
  initialSettings: NotificationSetting[];
};

type Message = {
  tone: "success" | "error";
  text: string;
};

export function NotificationSettingsForm({
  initialSettings,
}: NotificationSettingsFormProps) {
  const telegram = initialSettings.find(
    (setting) => setting.channel === "telegram",
  );
  const email = initialSettings.find((setting) => setting.channel === "email");

  const [telegramEnabled, setTelegramEnabled] = useState(
    telegram?.enabled ?? false,
  );
  const [telegramChatId, setTelegramChatId] = useState(
    telegram?.telegram_chat_id ?? "",
  );
  const [emailEnabled, setEmailEnabled] = useState(email?.enabled ?? false);
  const [saving, setSaving] = useState(false);
  const [testing, setTesting] = useState(false);
  const [message, setMessage] = useState<Message | null>(null);

  async function handleSave() {
    setSaving(true);
    setMessage(null);

    try {
      await api.put("/notification-settings", {
        settings: [
          {
            channel: "telegram",
            enabled: telegramEnabled,
            telegram_chat_id: telegramChatId || null,
          },
          { channel: "email", enabled: emailEnabled },
        ],
      });
      setMessage({ tone: "success", text: t("settings.settingsSaved") });
    } catch (error) {
      setMessage({
        tone: "error",
        text:
          error instanceof ApiError && error.code === "NETWORK_ERROR"
            ? t("errors.network")
            : t("settings.settingsSaveFailed"),
      });
    } finally {
      setSaving(false);
    }
  }

  async function handleTest() {
    setTesting(true);
    setMessage(null);

    try {
      await api.post("/notification-settings/test");
      setMessage({ tone: "success", text: t("settings.testSent") });
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) {
        setMessage({ tone: "error", text: t("settings.testConflict") });
      } else {
        setMessage({ tone: "error", text: t("settings.testFailed") });
      }
    } finally {
      setTesting(false);
    }
  }

  return (
    <div className="space-y-4">
      <div className="rounded-lg border border-slate-200 p-3">
        <div className="flex items-center gap-3">
          <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
            <Send className="h-4.5 w-4.5" aria-hidden />
          </span>
          <div className="min-w-0 flex-1">
            <p className="text-sm font-medium text-slate-800">
              {t("settings.telegram")}
            </p>
            <p className="text-xs text-slate-500">
              {t("settings.telegramHint")}
            </p>
          </div>
          <label className="inline-flex items-center gap-2 text-xs text-slate-600">
            <input
              type="checkbox"
              className="h-4 w-4 rounded border-slate-300 text-indigo-600"
              checked={telegramEnabled}
              onChange={(event) => setTelegramEnabled(event.target.checked)}
            />
            {t("settings.enableTelegram")}
          </label>
        </div>
        <div className="mt-3">
          <Label htmlFor="telegram-chat-id">
            {t("settings.telegramChatId")}
          </Label>
          <Input
            id="telegram-chat-id"
            dir="ltr"
            placeholder="123456789"
            value={telegramChatId}
            onChange={(event) => setTelegramChatId(event.target.value)}
          />
          <p className="mt-1 text-xs text-slate-500">
            {t("settings.telegramChatIdHint")}
          </p>
        </div>
      </div>

      <div className="flex items-center gap-3 rounded-lg border border-slate-200 p-3">
        <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
          <Mail className="h-4.5 w-4.5" aria-hidden />
        </span>
        <div className="min-w-0 flex-1">
          <p className="text-sm font-medium text-slate-800">
            {t("settings.email")}
          </p>
          <p className="text-xs text-slate-500">{t("settings.emailHint")}</p>
        </div>
        <label className="inline-flex items-center gap-2 text-xs text-slate-600">
          <input
            type="checkbox"
            className="h-4 w-4 rounded border-slate-300 text-indigo-600"
            checked={emailEnabled}
            onChange={(event) => setEmailEnabled(event.target.checked)}
          />
          {t("settings.enableEmail")}
        </label>
      </div>

      {message ? (
        <Alert variant={message.tone === "success" ? "success" : "error"}>
          {message.text}
        </Alert>
      ) : null}

      <div className="flex flex-wrap gap-2">
        <Button onClick={handleSave} disabled={saving}>
          {saving ? <Spinner /> : null}
          {t("settings.saveSettings")}
        </Button>
        <Button variant="outline" onClick={handleTest} disabled={testing}>
          {testing ? <Spinner /> : <Send className="h-4 w-4" aria-hidden />}
          {t("settings.testSend")}
        </Button>
      </div>
    </div>
  );
}
