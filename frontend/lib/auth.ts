import "server-only";
import { cache } from "react";
import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import type { User } from "@/lib/api/types";

const apiInternalUrl =
  process.env.API_INTERNAL_URL ??
  process.env.NEXT_PUBLIC_API_URL ??
  "http://localhost:8000";

// Sanctum only applies the session-cookie guard to requests that look like they
// come from the SPA. Server-side fetches must therefore send the origin too.
const frontendOrigin =
  process.env.APP_ORIGIN ??
  process.env.NEXT_PUBLIC_APP_URL ??
  "http://localhost:3000";

async function fetchCurrentUser(): Promise<User | null> {
  const cookieStore = await cookies();

  if (cookieStore.size === 0) {
    return null;
  }

  const cookieHeader = cookieStore
    .getAll()
    .map((cookie) => `${cookie.name}=${cookie.value}`)
    .join("; ");

  try {
    const response = await fetch(`${apiInternalUrl}/api/v1/auth/me`, {
      headers: {
        Accept: "application/json",
        Cookie: cookieHeader,
        Origin: frontendOrigin,
        Referer: `${frontendOrigin}/`,
      },
      cache: "no-store",
    });

    if (!response.ok) {
      return null;
    }

    const payload = (await response.json()) as {
      success: boolean;
      data?: User;
    };

    return payload.success && payload.data ? payload.data : null;
  } catch {
    return null;
  }
}

export const getCurrentUser = cache(fetchCurrentUser);

export async function requireUser(): Promise<User> {
  const user = await getCurrentUser();

  if (!user) {
    redirect("/login");
  }

  return user;
}
