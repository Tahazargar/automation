"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { api, ApiError } from "@/lib/api/client";
import { t } from "@/lib/i18n";
import { emailPattern, isStrongPassword } from "@/lib/validation";
import { Alert } from "@/components/ui/alert";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";

type Field = "name" | "email" | "password" | "password_confirmation";
type FieldErrors = Partial<Record<Field, string>>;

export function RegisterForm() {
  const router = useRouter();
  const [values, setValues] = useState({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
  });
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  function update(field: Field, value: string) {
    setValues((previous) => ({ ...previous, [field]: value }));
    setErrors((previous) => ({ ...previous, [field]: undefined }));
  }

  async function onSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormError(null);

    const nextErrors: FieldErrors = {};

    if (!values.name.trim()) {
      nextErrors.name = t("validation.nameRequired");
    } else if (values.name.trim().length < 2) {
      nextErrors.name = t("validation.nameMin");
    }

    if (!values.email.trim()) {
      nextErrors.email = t("validation.emailRequired");
    } else if (!emailPattern.test(values.email)) {
      nextErrors.email = t("validation.emailInvalid");
    }

    if (!values.password) {
      nextErrors.password = t("validation.passwordRequired");
    } else if (values.password.length < 8) {
      nextErrors.password = t("validation.passwordMin");
    } else if (!isStrongPassword(values.password)) {
      nextErrors.password = t("validation.passwordFormat");
    }

    if (values.password !== values.password_confirmation) {
      nextErrors.password_confirmation = t("validation.passwordConfirmed");
    }

    if (Object.keys(nextErrors).length > 0) {
      setErrors(nextErrors);
      return;
    }

    setLoading(true);

    try {
      await api.post("/auth/register", values);
      router.replace("/dashboard");
      router.refresh();
    } catch (error) {
      if (error instanceof ApiError && error.errors) {
        setErrors({
          name: error.errors.name?.[0],
          email: error.errors.email?.[0],
          password: error.errors.password?.[0],
        });
        setFormError(t("errors.validation"));
      } else if (error instanceof ApiError && error.code === "NETWORK_ERROR") {
        setFormError(t("errors.network"));
      } else {
        setFormError(t("errors.generic"));
      }
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
      <div className="mb-6">
        <h1 className="text-xl font-bold text-slate-900 sm:text-2xl">
          {t("auth.registerTitle")}
        </h1>
        <p className="mt-1.5 text-sm text-slate-500">
          {t("auth.registerSubtitle")}
        </p>
      </div>

      {formError ? (
        <Alert variant="error" className="mb-4">
          {formError}
        </Alert>
      ) : null}

      <form onSubmit={onSubmit} noValidate className="space-y-4">
        <div>
          <Label htmlFor="name">{t("auth.name")}</Label>
          <Input
            id="name"
            name="name"
            autoComplete="name"
            value={values.name}
            onChange={(event) => update("name", event.target.value)}
            aria-invalid={Boolean(errors.name)}
          />
          {errors.name ? (
            <p className="mt-1 text-xs text-rose-600">{errors.name}</p>
          ) : null}
        </div>

        <div>
          <Label htmlFor="email">{t("auth.email")}</Label>
          <Input
            id="email"
            name="email"
            type="email"
            autoComplete="email"
            dir="ltr"
            className="text-start"
            value={values.email}
            onChange={(event) => update("email", event.target.value)}
            aria-invalid={Boolean(errors.email)}
          />
          {errors.email ? (
            <p className="mt-1 text-xs text-rose-600">{errors.email}</p>
          ) : null}
        </div>

        <div>
          <Label htmlFor="password">{t("auth.password")}</Label>
          <Input
            id="password"
            name="password"
            type="password"
            autoComplete="new-password"
            dir="ltr"
            className="text-start"
            value={values.password}
            onChange={(event) => update("password", event.target.value)}
            aria-invalid={Boolean(errors.password)}
          />
          {errors.password ? (
            <p className="mt-1 text-xs text-rose-600">{errors.password}</p>
          ) : (
            <p className="mt-1 text-xs text-slate-400">
              {t("auth.passwordHint")}
            </p>
          )}
        </div>

        <div>
          <Label htmlFor="password_confirmation">
            {t("auth.passwordConfirmation")}
          </Label>
          <Input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            dir="ltr"
            className="text-start"
            value={values.password_confirmation}
            onChange={(event) =>
              update("password_confirmation", event.target.value)
            }
            aria-invalid={Boolean(errors.password_confirmation)}
          />
          {errors.password_confirmation ? (
            <p className="mt-1 text-xs text-rose-600">
              {errors.password_confirmation}
            </p>
          ) : null}
        </div>

        <Button type="submit" className="w-full" disabled={loading}>
          {loading ? (
            <>
              <Spinner />
              {t("auth.submitting")}
            </>
          ) : (
            t("auth.submitRegister")
          )}
        </Button>
      </form>

      <p className="mt-6 text-center text-sm text-slate-500">
        {t("auth.haveAccount")}{" "}
        <Link
          href="/login"
          className="font-medium text-indigo-600 hover:text-indigo-700"
        >
          {t("auth.goLogin")}
        </Link>
      </p>
    </div>
  );
}
