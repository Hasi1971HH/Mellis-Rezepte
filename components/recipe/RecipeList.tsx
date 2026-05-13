"use client";

import { useState, useMemo } from "react";
import type { RecipeSummary } from "@/lib/db/recipes";
import RecipeCard from "./RecipeCard";
import { CATEGORIES } from "@/lib/utils";

interface RecipeListProps {
  recipes: RecipeSummary[];
}

export default function RecipeList({ recipes }: RecipeListProps) {
  const [search, setSearch] = useState("");
  const [activeCategory, setActiveCategory] = useState<string>("Alle");

  const filtered = useMemo(() => {
    return recipes.filter((r) => {
      const matchesSearch =
        !search ||
        r.title.toLowerCase().includes(search.toLowerCase()) ||
        r.tags.some((t) =>
          t.name.toLowerCase().includes(search.toLowerCase())
        ) ||
        (r.category?.toLowerCase().includes(search.toLowerCase()) ?? false);

      const matchesCategory =
        activeCategory === "Alle" || r.category === activeCategory;

      return matchesSearch && matchesCategory;
    });
  }, [recipes, search, activeCategory]);

  const categories = ["Alle", ...CATEGORIES];

  return (
    <div>
      {/* Sticky search + filter */}
      <div className="sticky top-14 z-30 bg-[var(--background)] border-b border-[var(--border)] px-4 pt-3 pb-3 space-y-3">
        <div className="relative">
          <svg
            className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--muted)]"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path
              strokeLinecap="round"
              strokeLinejoin="round"
              strokeWidth={2}
              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
            />
          </svg>
          <input
            type="search"
            placeholder="Rezept suchen…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full pl-9 pr-4 py-2.5 rounded-xl bg-[var(--surface)] border border-[var(--border)] text-sm outline-none focus:border-[var(--primary)] transition-colors"
          />
        </div>

        {/* Category filter pills */}
        <div className="flex gap-2 overflow-x-auto pb-1 scrollbar-hide -mx-1 px-1">
          {categories.map((cat) => (
            <button
              key={cat}
              onClick={() => setActiveCategory(cat)}
              className={`shrink-0 px-3 py-1.5 rounded-full text-xs font-medium transition-colors ${
                activeCategory === cat
                  ? "bg-[var(--primary)] text-white"
                  : "bg-[var(--surface)] border border-[var(--border)] text-[var(--muted)]"
              }`}
            >
              {cat}
            </button>
          ))}
        </div>
      </div>

      {/* Recipe grid */}
      <div className="px-4 pt-4 pb-4">
        {filtered.length === 0 ? (
          <div className="text-center py-16 text-[var(--muted)]">
            <span className="text-5xl block mb-3">🔍</span>
            <p className="text-base font-medium">Keine Rezepte gefunden</p>
            <p className="text-sm mt-1">Versuche einen anderen Suchbegriff</p>
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {filtered.map((recipe) => (
              <RecipeCard key={recipe.id} recipe={recipe} />
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
