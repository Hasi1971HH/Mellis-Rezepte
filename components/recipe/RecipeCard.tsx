import Link from "next/link";
import type { RecipeSummary } from "@/lib/db/recipes";
import { formatTime, totalTime } from "@/lib/utils";

interface RecipeCardProps {
  recipe: RecipeSummary;
}

export default function RecipeCard({ recipe }: RecipeCardProps) {
  const total = totalTime(recipe.prepTimeMin, recipe.cookTimeMin);
  const imgSrc = recipe.coverPhoto
    ? `/api/uploads/${recipe.coverPhoto.filename}`
    : null;

  return (
    <Link href={`/rezept/${recipe.id}`} className="block">
      <div className="bg-[var(--surface)] rounded-2xl overflow-hidden border border-[var(--border)] active:scale-[0.98] transition-transform">
        {imgSrc ? (
          <div className="aspect-[4/3] overflow-hidden bg-gray-100">
            <img
              src={imgSrc}
              alt={recipe.title}
              className="w-full h-full object-cover"
              loading="lazy"
            />
          </div>
        ) : (
          <div className="aspect-[4/3] bg-gradient-to-br from-orange-50 to-amber-100 flex items-center justify-center">
            <span className="text-5xl">🍽️</span>
          </div>
        )}
        <div className="p-4">
          <div className="flex items-start justify-between gap-2 mb-2">
            <h2 className="font-semibold text-base leading-tight line-clamp-2">
              {recipe.title}
            </h2>
          </div>
          <div className="flex items-center gap-2 flex-wrap">
            {recipe.category && (
              <span className="text-xs bg-orange-50 text-orange-700 px-2 py-0.5 rounded-full font-medium">
                {recipe.category}
              </span>
            )}
            {total > 0 && (
              <span className="text-xs text-[var(--muted)] flex items-center gap-1">
                <svg className="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {formatTime(total)}
              </span>
            )}
            {recipe.servings && (
              <span className="text-xs text-[var(--muted)]">
                {recipe.servings} Port.
              </span>
            )}
          </div>
          {recipe.tags.length > 0 && (
            <div className="flex flex-wrap gap-1 mt-2">
              {recipe.tags.slice(0, 3).map((tag) => (
                <span
                  key={tag.id}
                  className="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-full"
                >
                  {tag.name}
                </span>
              ))}
            </div>
          )}
        </div>
      </div>
    </Link>
  );
}
