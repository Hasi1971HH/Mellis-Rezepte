import { notFound, redirect } from "next/navigation";
import { getRecipe, getAllTags } from "@/lib/db/recipes";
import { isAuthenticated } from "@/lib/auth/session";
import RecipeForm from "@/components/recipe/RecipeForm";
import Header from "@/components/layout/Header";
import { ToastContainer } from "@/components/ui/Toast";

export const dynamic = "force-dynamic";

interface Props {
  params: Promise<{ id: string }>;
}

export default async function EditRecipePage({ params }: Props) {
  const { id } = await params;
  const loggedIn = await isAuthenticated();
  if (!loggedIn) redirect(`/login?redirect=/rezept/${id}/bearbeiten`);

  const [recipe, tags] = await Promise.all([getRecipe(id), getAllTags()]);
  if (!recipe) notFound();

  const tagNames = tags.map((t) => t.name);

  return (
    <>
      <ToastContainer />
      <Header title="Rezept bearbeiten" backHref={`/rezept/${id}`} />
      <RecipeForm recipe={recipe} allTags={tagNames} />
    </>
  );
}
