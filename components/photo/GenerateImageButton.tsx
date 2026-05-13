"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { toast } from "@/components/ui/Toast";

interface GenerateImageButtonProps {
  recipeId: string;
}

export default function GenerateImageButton({ recipeId }: GenerateImageButtonProps) {
  const [loading, setLoading] = useState(false);
  const router = useRouter();

  async function handleGenerate() {
    setLoading(true);
    try {
      const res = await fetch(`/api/rezepte/${recipeId}/bild-generieren`, {
        method: "POST",
      });
      if (!res.ok) {
        const data = await res.json();
        throw new Error(data.error ?? "Fehler");
      }
      toast("Titelbild wurde generiert! 🎨");
      router.refresh();
    } catch (err) {
      toast(err instanceof Error ? err.message : "Fehler beim Generieren", "error");
    } finally {
      setLoading(false);
    }
  }

  return (
    <button
      onClick={handleGenerate}
      disabled={loading}
      className="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] text-sm font-medium active:bg-gray-50 transition-colors disabled:opacity-50"
    >
      <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
      </svg>
      {loading ? "KI generiert Bild…" : "Titelbild per KI generieren"}
    </button>
  );
}
