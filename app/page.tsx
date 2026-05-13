import { listRecipes } from "@/lib/db/recipes";
import RecipeList from "@/components/recipe/RecipeList";
import Header from "@/components/layout/Header";
import { isAuthenticated } from "@/lib/auth/session";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  const [recipes, loggedIn] = await Promise.all([
    listRecipes(),
    isAuthenticated(),
  ]);

  return (
    <>
      <Header title="Mellis Rezepte 🍳" isLoggedIn={loggedIn} />
      {recipes.length === 0 ? (
        <div className="text-center py-20 px-4 text-[var(--muted)]">
          <span className="text-6xl block mb-4">👩‍🍳</span>
          <h2 className="text-xl font-bold text-[var(--foreground)] mb-2">
            Noch keine Rezepte
          </h2>
          <p className="text-sm">Füge dein erstes Rezept hinzu!</p>
        </div>
      ) : (
        <RecipeList recipes={recipes} />
      )}
    </>
  );
}
