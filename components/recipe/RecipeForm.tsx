"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import IngredientEditor, { newIngredient, type Ingredient } from "./IngredientEditor";
import StepEditor, { newStep, type Step } from "./StepEditor";
import TagSelector from "./TagSelector";
import AiExtractionFlow from "@/components/photo/AiExtractionFlow";
import type { RecipeWithDetails } from "@/lib/db/recipes";
import type { ExtractedRecipe } from "@/lib/ai/extract-recipe";
import { CATEGORIES } from "@/lib/utils";
import { toast } from "@/components/ui/Toast";

interface RecipeFormProps {
  recipe?: RecipeWithDetails;
  allTags?: string[];
}

type Mode = "manual" | "ai";

function recipeToFormState(recipe: RecipeWithDetails) {
  return {
    title: recipe.title,
    description: recipe.description ?? "",
    category: recipe.category ?? "",
    servings: recipe.servings?.toString() ?? "",
    prepTimeMin: recipe.prepTimeMin?.toString() ?? "",
    cookTimeMin: recipe.cookTimeMin?.toString() ?? "",
    source: recipe.source ?? "",
    notes: recipe.notes ?? "",
    ingredients: recipe.ingredients.map((ing) => ({
      id: ing.id,
      amount: ing.amount ?? "",
      unit: ing.unit ?? "",
      name: ing.name,
      note: ing.note ?? "",
    })),
    steps: recipe.steps.map((s) => ({ id: s.id, description: s.description })),
    tagNames: recipe.tags.map((t) => t.name),
  };
}

export default function RecipeForm({ recipe, allTags = [] }: RecipeFormProps) {
  const router = useRouter();
  const isEdit = !!recipe;

  const [mode, setMode] = useState<Mode>("manual");
  const [saving, setSaving] = useState(false);

  const [title, setTitle] = useState(recipe?.title ?? "");
  const [description, setDescription] = useState(recipe?.description ?? "");
  const [category, setCategory] = useState(recipe?.category ?? "");
  const [servings, setServings] = useState(recipe?.servings?.toString() ?? "");
  const [prepTimeMin, setPrepTimeMin] = useState(recipe?.prepTimeMin?.toString() ?? "");
  const [cookTimeMin, setCookTimeMin] = useState(recipe?.cookTimeMin?.toString() ?? "");
  const [source, setSource] = useState(recipe?.source ?? "");
  const [notes, setNotes] = useState(recipe?.notes ?? "");
  const [ingredients, setIngredients] = useState<Ingredient[]>(
    recipe
      ? recipe.ingredients.map((ing) => ({
          id: ing.id,
          amount: ing.amount ?? "",
          unit: ing.unit ?? "",
          name: ing.name,
          note: ing.note ?? "",
        }))
      : [newIngredient()]
  );
  const [steps, setSteps] = useState<Step[]>(
    recipe
      ? recipe.steps.map((s) => ({ id: s.id, description: s.description }))
      : [newStep()]
  );
  const [tagNames, setTagNames] = useState<string[]>(
    recipe ? recipe.tags.map((t) => t.name) : []
  );

  function applyExtracted(extracted: ExtractedRecipe) {
    setTitle(extracted.titel ?? "");
    setDescription(extracted.beschreibung ?? "");
    setCategory(extracted.kategorie ?? "");
    setServings(extracted.portionen?.toString() ?? "");
    setPrepTimeMin(extracted.zubereitungszeit_min?.toString() ?? "");
    setCookTimeMin(extracted.kochzeit_min?.toString() ?? "");
    setNotes(extracted.notizen ?? "");
    setIngredients(
      extracted.zutaten.map((z) => ({
        id: Math.random().toString(36).slice(2),
        amount: z.menge ?? "",
        unit: z.einheit ?? "",
        name: z.name,
        note: z.hinweis ?? "",
      }))
    );
    setSteps(
      extracted.schritte.map((s) => ({
        id: Math.random().toString(36).slice(2),
        description: s,
      }))
    );
    setTagNames(extracted.tags ?? []);
    setMode("manual");
    toast("Rezept erkannt! Bitte prüfen und anpassen.", "info");
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    setSaving(true);

    const payload = {
      title,
      description: description || undefined,
      category: category || undefined,
      servings: servings ? parseInt(servings) : undefined,
      prepTimeMin: prepTimeMin ? parseInt(prepTimeMin) : undefined,
      cookTimeMin: cookTimeMin ? parseInt(cookTimeMin) : undefined,
      source: source || undefined,
      notes: notes || undefined,
      ingredients: ingredients
        .filter((ing) => ing.name.trim())
        .map((ing) => ({
          amount: ing.amount || undefined,
          unit: ing.unit || undefined,
          name: ing.name.trim(),
          note: ing.note || undefined,
        })),
      steps: steps
        .filter((s) => s.description.trim())
        .map((s) => ({ description: s.description.trim() })),
      tagNames,
    };

    try {
      const url = isEdit ? `/api/rezepte/${recipe.id}` : "/api/rezepte";
      const method = isEdit ? "PUT" : "POST";
      const res = await fetch(url, {
        method,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });

      if (!res.ok) {
        const data = await res.json();
        throw new Error(data.error ?? "Fehler");
      }

      if (isEdit) {
        toast("Rezept gespeichert!");
        router.push(`/rezept/${recipe.id}`);
      } else {
        const data = await res.json();
        toast("Rezept erstellt!");
        router.push(`/rezept/${data.id}`);
      }
    } catch (err) {
      toast(err instanceof Error ? err.message : "Speichern fehlgeschlagen", "error");
      setSaving(false);
    }
  }

  return (
    <form onSubmit={handleSubmit} className="px-4 py-4 space-y-6">
      {/* Mode toggle (only for new recipes) */}
      {!isEdit && (
        <div className="flex rounded-xl overflow-hidden border border-[var(--border)] bg-[var(--surface)]">
          {(["manual", "ai"] as const).map((m) => (
            <button
              key={m}
              type="button"
              onClick={() => setMode(m)}
              className={`flex-1 py-3 text-sm font-medium transition-colors ${
                mode === m
                  ? "bg-[var(--primary)] text-white"
                  : "text-[var(--muted)]"
              }`}
            >
              {m === "manual" ? "✍️ Manuell eingeben" : "📷 Foto hochladen (KI)"}
            </button>
          ))}
        </div>
      )}

      {mode === "ai" ? (
        <AiExtractionFlow onExtracted={applyExtracted} />
      ) : (
        <>
          {/* Basic info */}
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-semibold mb-1.5">Titel *</label>
              <input
                type="text"
                required
                placeholder="z.B. Schokoladenkuchen"
                value={title}
                onChange={(e) => setTitle(e.target.value)}
                className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
              />
            </div>

            <div>
              <label className="block text-sm font-semibold mb-1.5">Beschreibung</label>
              <textarea
                placeholder="Kurze Beschreibung des Rezepts…"
                value={description}
                onChange={(e) => setDescription(e.target.value)}
                rows={2}
                className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)] resize-none"
              />
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-sm font-semibold mb-1.5">Kategorie</label>
                <select
                  value={category}
                  onChange={(e) => setCategory(e.target.value)}
                  className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
                >
                  <option value="">— auswählen —</option>
                  {CATEGORIES.map((c) => (
                    <option key={c} value={c}>{c}</option>
                  ))}
                </select>
              </div>

              <div>
                <label className="block text-sm font-semibold mb-1.5">Portionen</label>
                <input
                  type="number"
                  inputMode="numeric"
                  min={1}
                  placeholder="4"
                  value={servings}
                  onChange={(e) => setServings(e.target.value)}
                  className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
                />
              </div>
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-sm font-semibold mb-1.5">Vorbereitung (Min.)</label>
                <input
                  type="number"
                  inputMode="numeric"
                  min={0}
                  placeholder="15"
                  value={prepTimeMin}
                  onChange={(e) => setPrepTimeMin(e.target.value)}
                  className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
                />
              </div>
              <div>
                <label className="block text-sm font-semibold mb-1.5">Kochen (Min.)</label>
                <input
                  type="number"
                  inputMode="numeric"
                  min={0}
                  placeholder="30"
                  value={cookTimeMin}
                  onChange={(e) => setCookTimeMin(e.target.value)}
                  className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
                />
              </div>
            </div>
          </div>

          {/* Ingredients */}
          <div>
            <h2 className="text-base font-bold mb-3 text-[var(--primary)]">Zutaten</h2>
            <IngredientEditor ingredients={ingredients} onChange={setIngredients} />
          </div>

          {/* Steps */}
          <div>
            <h2 className="text-base font-bold mb-3 text-[var(--primary)]">Zubereitung</h2>
            <StepEditor steps={steps} onChange={setSteps} />
          </div>

          {/* Tags */}
          <div>
            <label className="block text-sm font-semibold mb-1.5">Tags</label>
            <TagSelector
              selectedTags={tagNames}
              onChange={setTagNames}
              suggestions={allTags}
            />
          </div>

          {/* Source + Notes */}
          <div className="space-y-4">
            <div>
              <label className="block text-sm font-semibold mb-1.5">Quelle</label>
              <input
                type="text"
                placeholder="z.B. Mama, Chefkoch, etc."
                value={source}
                onChange={(e) => setSource(e.target.value)}
                className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
              />
            </div>

            <div>
              <label className="block text-sm font-semibold mb-1.5">Notizen</label>
              <textarea
                placeholder="Tipps, Variationen, Hinweise…"
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
                rows={3}
                className="w-full px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)] resize-none"
              />
            </div>
          </div>

          {/* Submit */}
          <button
            type="submit"
            disabled={saving || !title.trim()}
            className="w-full py-4 rounded-xl bg-[var(--primary)] text-white font-semibold text-base disabled:opacity-50 active:bg-[var(--primary-hover)] transition-colors"
          >
            {saving ? "Wird gespeichert…" : isEdit ? "Änderungen speichern" : "Rezept speichern"}
          </button>
        </>
      )}
    </form>
  );
}

void recipeToFormState;
