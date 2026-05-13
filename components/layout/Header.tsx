"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";

interface HeaderProps {
  title?: string;
  backHref?: string;
  isLoggedIn?: boolean;
  actions?: React.ReactNode;
}

export default function Header({
  title = "Mellis Rezepte",
  backHref,
  isLoggedIn,
  actions,
}: HeaderProps) {
  const router = useRouter();

  async function handleLogout() {
    await fetch("/api/auth/logout", { method: "POST" });
    router.refresh();
  }

  return (
    <header className="sticky top-0 z-40 bg-[var(--surface)] border-b border-[var(--border)] pt-[env(safe-area-inset-top)]">
      <div className="flex items-center h-14 px-4 max-w-2xl mx-auto gap-2">
        {backHref && (
          <Link
            href={backHref}
            className="p-2 -ml-2 rounded-full text-[var(--muted)] hover:text-[var(--foreground)]"
          >
            <svg
              className="w-5 h-5"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M15 19l-7-7 7-7"
              />
            </svg>
          </Link>
        )}
        <h1 className="flex-1 font-semibold text-lg truncate">{title}</h1>
        {actions}
        {isLoggedIn && (
          <button
            onClick={handleLogout}
            className="text-xs text-[var(--muted)] hover:text-[var(--foreground)] px-2 py-1"
          >
            Abmelden
          </button>
        )}
      </div>
    </header>
  );
}
