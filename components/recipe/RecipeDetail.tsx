"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import type { RecipeWithDetails } from "@/lib/db/recipes";
import { formatTime, totalTime } from "@/lib/utils";
import { toast } from "@/components/ui/Toast";
import GenerateImageButton from "@/components/photo/GenerateImageButton";

interface RecipeDetailProps {
  recipe: RecipeWithDetails;
  isLoggedIn: boolean;
}

export default function RecipeDetail({ recipe, isLoggedIn }: RecipeDetailProps) {
  const router = useRouter();
  const [checkedIngredients, setCheckedIngredients] = useState<Set<string>>(new Set());
  const [activeStep, setActiveStep] = useState<number | null>(null);
  const [deleting, setDeleting] = useState(false);

  const total = totalTime(recipe.prepTimeMin, recipe.cookTimeMin);
  const coverPhoto = recipe.photos.find((p) => p.isCover === 1) ?? recipe.photos[0];

  function toggleIngredient(id: string) {
    setCheckedIngredients((prev) => {
      const next = new Set(prev);
      if (next.has(id)) next.delete(id);
      else next.add(id);
      return next;
    });
  }

  async function handleDelete() {
    if (!confirm(`Rezept "${recipe.title}" wirklich löschen?`)) return;
    setDeleting(true);
    try {
      const res = await fetch(`/api/rezepte/${recipe.id}`, { method: "DELETE" });
      if (!res.ok) throw new Error();
      toast("Rezept gelöscht");
      router.push("/");
    } catch {
      toast("Fehler beim Löschen", "error");
      setDeleting(false);
    }
  }

  return (
    <div>
      {/* Hero image */}
      {coverPhoto ? (
        <div className="aspect-[16/9] overflow-hidden bg-gray-100">
          <img
            src={`/api/uploads/${coverPhoto.filename}`}
            alt={recipe.title}
            className="w-full h-full object-cover"
          />
        </div>
      ) : (
        <div className="aspect-[16/9] bg-gradient-to-br from-orange-50 to-amber-100 flex items-center justify-center">
          <span className="text-7xl">🍽️</span>
        </div>
      )}

      <div className="px-4 py-5">
        {/* Title + category */}
        <div className="mb-1">
          {recipe.category && (
            <span className="text-xs text-[var(--primary)] font-semibold uppercase tracking-wider">
              {recipe.category}
            </span>
          )}
          <h1 className="text-2xl font-bold mt-1 leading-tight">{recipe.title}</h1>
        </div>

        {recipe.description && (
          <p className="text-[var(--muted)] text-sm mt-2 mb-4 leading-relaxed">
            {recipe.description}
          </p>
        )}

        {/* Meta row */}
        {(recipe.servings || recipe.prepTimeMin || recipe.cookTimeMin) && (
          <div className="flex gap-4 flex-wrap mb-5 p-3 bg-[var(--surface)] rounded-xl border border-[var(--border)]">
            {recipe.servings && (
              <div className="text-center">
                <div className="text-xs text-[var(--muted)] mb-0.5">Portionen</div>
                <div className="font-semibold text-sm">{recipe.servings}</div>
              </div>
            )}
            {recipe.prepTimeMin && (
              <div className="text-center">
                <div className="text-xs text-[var(--muted)] mb-0.5">Vorbereitung</div>
                <div className="font-semibold text-sm">{formatTime(recipe.prepTimeMin)}</div>
              </div>
            )}
            {recipe.cookTimeMin && (
              <div className="text-center">
                <div className="text-xs text-[var(--muted)] mb-0.5">Kochen</div>
                <div className="font-semibold text-sm">{formatTime(recipe.cookTimeMin)}</div>
              </div>
            )}
            {total > 0 && (
              <div className="text-center">
                <div className="text-xs text-[var(--muted)] mb-0.5">Gesamt</div>
                <div className="font-semibold text-sm">{formatTime(total)}</div>
              </div>
            )}
          </div>
        )}

        {/* Tags */}
        {recipe.tags.length > 0 && (
          <div className="flex flex-wrap gap-2 mb-5">
            {recipe.tags.map((tag) => (
              <span
                key={tag.id}
                className="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full"
              >
                {tag.name}
              </span>
            ))}
          </div>
        )}

        {/* Ingredients */}
        {recipe.ingredients.length > 0 && (
          <div className="mb-6">
            <h2 className="text-lg font-bold mb-3 text-[var(--primary)]">Zutaten</h2>
            <div className="space-y-2">
              {recipe.ingredients.map((ing) => (
                <button
                  key={ing.id}
                  onClick={() => toggleIngredient(ing.id)}
                  className="w-full flex items-center gap-3 p-3 rounded-xl bg-[var(--surface)] border border-[var(--border)] text-left active:bg-gray-50 transition-colors"
                >
                  <div
                    className={`w-5 h-5 rounded-full border-2 shrink-0 flex items-center justify-center transition-all ${
                      checkedIngredients.has(ing.id)
                        ? "bg-green-500 border-green-500"
                        : "border-gray-300"
                    }`}
                  >
                    {checkedIngredients.has(ing.id) && (
                      <svg className="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={3} d="M5 13l4 4L19 7" />
                      </svg>
                    )}
                  </div>
                  <div className={`flex-1 ${checkedIngredients.has(ing.id) ? "line-through text-[var(--muted)]" : ""}`}>
                    <span className="font-medium text-sm">
                      {[ing.amount, ing.unit].filter(Boolean).join(" ")}
                      {(ing.amount || ing.unit) ? " " : ""}
                    </span>
                    <span className="text-sm">{ing.name}</span>
                    {ing.note && (
                      <span className="text-xs text-[var(--muted)] ml-1">({ing.note})</span>
                    )}
                  </div>
                </button>
              ))}
            </div>
          </div>
        )}

        {/* Steps */}
        {recipe.steps.length > 0 && (
          <div className="mb-6">
            <h2 className="text-lg font-bold mb-3 text-[var(--primary)]">Zubereitung</h2>
            <div className="space-y-3">
              {recipe.steps.map((step, i) => (
                <button
                  key={step.id}
                  onClick={() => setActiveStep(activeStep === i ? null : i)}
                  className={`w-full flex gap-3 p-4 rounded-xl border text-left transition-all ${
                    activeStep === i
                      ? "border-[var(--primary)] bg-orange-50"
                      : "border-[var(--border)] bg-[var(--surface)]"
                  }`}
                >
                  <div
                    className={`w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-xs font-bold ${
                      activeStep === i
                        ? "bg-[var(--primary)] text-white"
                        : "bg-gray-100 text-[var(--muted)]"
                    }`}
                  >
                    {i + 1}
                  </div>
                  <p className="text-sm leading-relaxed pt-0.5">{step.description}</p>
                </button>
              ))}
            </div>
          </div>
        )}

        {/* Notes */}
        {recipe.notes && (
          <div className="mb-6">
            <h2 className="text-lg font-bold mb-3 text-[var(--primary)]">Notizen</h2>
            <div className="p-4 bg-amber-50 border border-amber-100 rounded-xl">
              <p className="text-sm leading-relaxed whitespace-pre-wrap">{recipe.notes}</p>
            </div>
          </div>
        )}

        {recipe.source && (
          <p className="text-xs text-[var(--muted)] mb-6">
            Quelle: {recipe.source}
          </p>
        )}

        {/* Actions */}
        <div className="flex flex-col gap-3">
          {/* PDF Export */}
          <a
            href={`/api/rezepte/${recipe.id}/pdf`}
            target="_blank"
            rel="noopener noreferrer"
            className="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] text-sm font-medium text-[var(--foreground)] active:bg-gray-50 transition-colors"
          >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            Als PDF speichern
          </a>

          {isLoggedIn && (
            <>
              <GenerateImageButton recipeId={recipe.id} />

              <Link
                href={`/rezept/${recipe.id}/bearbeiten`}
                className="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] text-sm font-medium active:bg-gray-50 transition-colors"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Bearbeiten
              </Link>

              <button
                onClick={handleDelete}
                disabled={deleting}
                className="flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-red-200 bg-red-50 text-sm font-medium text-red-600 active:bg-red-100 transition-colors disabled:opacity-50"
              >
                <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                {deleting ? "Wird gelöscht…" : "Rezept löschen"}
              </button>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
