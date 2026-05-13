import { notFound } from "next/navigation";
import { getRecipe } from "@/lib/db/recipes";
import { isAuthenticated } from "@/lib/auth/session";
import RecipeDetail from "@/components/recipe/RecipeDetail";
import Header from "@/components/layout/Header";
import { ToastContainer } from "@/components/ui/Toast";

export const dynamic = "force-dynamic";

interface Props {
  params: Promise<{ id: string }>;
}

export async function generateMetadata({ params }: Props) {
  const { id } = await params;
  const recipe = await getRecipe(id);
  return { title: recipe ? `${recipe.title} – Mellis Rezepte` : "Rezept nicht gefunden" };
}

export default async function RecipePage({ params }: Props) {
  const { id } = await params;
  const [recipe, loggedIn] = await Promise.all([
    getRecipe(id),
    isAuthenticated(),
  ]);

  if (!recipe) notFound();

  return (
    <>
      <ToastContainer />
      <Header title={recipe.title} backHref="/" isLoggedIn={loggedIn} />
      <RecipeDetail recipe={recipe} isLoggedIn={loggedIn} />
    </>
  );
}
