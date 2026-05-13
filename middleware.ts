import { NextRequest, NextResponse } from "next/server";
import { getSessionFromRequest } from "@/lib/auth/session";

const PROTECTED_PAGES = ["/rezept/neu", "/rezept/", "/login"];

export async function middleware(req: NextRequest) {
  const { pathname } = req.nextUrl;

  // Protect write-only pages (new recipe, edit recipe)
  const isProtectedPage =
    pathname === "/rezept/neu" ||
    pathname.match(/^\/rezept\/[^/]+\/bearbeiten/);

  if (isProtectedPage) {
    const authenticated = await getSessionFromRequest(req);
    if (!authenticated) {
      const loginUrl = new URL("/login", req.url);
      loginUrl.searchParams.set("redirect", pathname);
      return NextResponse.redirect(loginUrl);
    }
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/rezept/neu", "/rezept/:id/bearbeiten"],
};

void PROTECTED_PAGES;
