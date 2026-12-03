import { NextResponse, type NextRequest } from "next/server";

const sessionCookieName = process.env.SESSION_COOKIE_NAME ?? "crawler_session";

const protectedPrefixes = [
  "/dashboard",
  "/services",
  "/runs",
  "/results",
  "/settings",
  "/profile",
];

export function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  const isProtected =
    pathname === "/" ||
    protectedPrefixes.some(
      (prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`),
    );

  if (!isProtected) {
    return NextResponse.next();
  }

  if (!request.cookies.has(sessionCookieName)) {
    const loginUrl = new URL("/login", request.url);
    loginUrl.searchParams.set("next", pathname);
    return NextResponse.redirect(loginUrl);
  }

  return NextResponse.next();
}

export const config = {
  matcher: [
    "/",
    "/dashboard/:path*",
    "/services/:path*",
    "/runs/:path*",
    "/results/:path*",
    "/settings/:path*",
    "/profile/:path*",
  ],
};
