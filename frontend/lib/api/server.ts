import "server-only";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import type { PaginationLinks, PaginationMeta } from "@/lib/api/types";

const apiInternalUrl =
  process.env.API_INTERNAL_URL ??
  process.env.NEXT_PUBLIC_API_URL ??
  "http://localhost:8000";

// Sanctum only applies the session-cookie guard to requests that look like they
// come from the SPA, so server-side fetches must send the origin too.
const frontendOrigin =
  process.env.APP_ORIGIN ??
  process.env.NEXT_PUBLIC_APP_URL ??
  "http://localhost:3000";

type Envelope<T> = {
  success?: boolean;
  message?: string | null;
  data?: T;
  meta?: PaginationMeta;
  links?: PaginationLinks;
};

export type ServerApiResult<T> = {
  data: T;
  meta: PaginationMeta | null;
  links: PaginationLinks | null;
};

export class ServerApiError extends Error {
  readonly status: number;
  readonly code: string;

  constructor(status: number, code: string, message: string) {
    super(message);
    this.name = "ServerApiError";
    this.status = status;
    this.code = code;
  }
}

/**
 * Reads data from the API on the server using the current session cookie.
 * Redirects to the login page if the session is no longer valid.
 */
export async function serverApiGet<T>(
  path: string,
): Promise<ServerApiResult<T>> {
  const cookieStore = await cookies();
  const cookieHeader = cookieStore
    .getAll()
    .map((cookie) => `${cookie.name}=${cookie.value}`)
    .join("; ");

  const response = await fetch(`${apiInternalUrl}/api/v1${path}`, {
    headers: {
      Accept: "application/json",
      ...(cookieHeader ? { Cookie: cookieHeader } : {}),
      Origin: frontendOrigin,
      Referer: `${frontendOrigin}/`,
    },
    cache: "no-store",
  });

  if (response.status === 401) {
    redirect("/login");
  }

  const payload = (await response.json().catch(() => null)) as
    (Envelope<T> & { code?: string }) | null;

  if (!response.ok || !payload || payload.success !== true) {
    throw new ServerApiError(
      response.status,
      payload?.code ?? "UNKNOWN_ERROR",
      payload?.message ?? "Request failed.",
    );
  }

  return {
    data: payload.data as T,
    meta: payload.meta ?? null,
    links: payload.links ?? null,
  };
}
