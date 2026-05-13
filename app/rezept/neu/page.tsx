import { getAllTags } from "@/lib/db/recipes";
import RecipeForm from "@/components/recipe/RecipeForm";
import Header from "@/components/layout/Header";
import { ToastContainer } from "@/components/ui/Toast";

export const dynamic = "force-dynamic";

export default async function NewRecipePage() {
  const tags = await getAllTags();
  const tagNames = tags.map((t) => t.name);

  return (
    <>
      <ToastContainer />
      <Header title="Neues Rezept" backHref="/" />
      <RecipeForm allTags={tagNames} />
    </>
  );
}
