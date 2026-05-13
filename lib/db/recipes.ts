import { db } from "@/db";
import {
  recipes,
  ingredients,
  steps,
  tags,
  recipeTags,
  photos,
  type Recipe,
  type Ingredient,
  type Step,
  type Tag,
  type Photo,
} from "@/db/schema";
import { eq, inArray, like, or, desc } from "drizzle-orm";
import { generateId } from "@/lib/utils";

export type RecipeWithDetails = Recipe & {
  ingredients: Ingredient[];
  steps: Step[];
  tags: Tag[];
  photos: Photo[];
};

export type RecipeSummary = Recipe & {
  tags: Tag[];
  coverPhoto: Photo | null;
};

export async function listRecipes(search?: string): Promise<RecipeSummary[]> {
  let recipeRows: Recipe[];

  if (search) {
    recipeRows = await db
      .select()
      .from(recipes)
      .where(or(like(recipes.title, `%${search}%`), like(recipes.category, `%${search}%`)))
      .orderBy(desc(recipes.createdAt));
  } else {
    recipeRows = await db
      .select()
      .from(recipes)
      .orderBy(desc(recipes.createdAt));
  }

  if (recipeRows.length === 0) return [];

  const recipeIds = recipeRows.map((r) => r.id);

  const [recipeTagRows, tagRows, photoRows] = await Promise.all([
    db.select().from(recipeTags).where(inArray(recipeTags.recipeId, recipeIds)),
    db.select().from(tags),
    db
      .select()
      .from(photos)
      .where(inArray(photos.recipeId, recipeIds)),
  ]);

  const tagMap = new Map(tagRows.map((t) => [t.id, t]));
  const recipeTagMap = new Map<string, Tag[]>();
  for (const rt of recipeTagRows) {
    const tag = tagMap.get(rt.tagId);
    if (!tag) continue;
    const arr = recipeTagMap.get(rt.recipeId) ?? [];
    arr.push(tag);
    recipeTagMap.set(rt.recipeId, arr);
  }

  const coverPhotoMap = new Map<string, Photo>();
  for (const p of photoRows) {
    if (p.isCover === 1 && !coverPhotoMap.has(p.recipeId)) {
      coverPhotoMap.set(p.recipeId, p);
    }
  }
  for (const p of photoRows) {
    if (!coverPhotoMap.has(p.recipeId)) {
      coverPhotoMap.set(p.recipeId, p);
    }
  }

  return recipeRows.map((r) => ({
    ...r,
    tags: recipeTagMap.get(r.id) ?? [],
    coverPhoto: coverPhotoMap.get(r.id) ?? null,
  }));
}

export async function getRecipe(id: string): Promise<RecipeWithDetails | null> {
  const recipeRows = await db
    .select()
    .from(recipes)
    .where(eq(recipes.id, id))
    .limit(1);

  if (recipeRows.length === 0) return null;
  const recipe = recipeRows[0];

  const [ingredientRows, stepRows, recipeTagRows, photoRows] =
    await Promise.all([
      db
        .select()
        .from(ingredients)
        .where(eq(ingredients.recipeId, id))
        .orderBy(ingredients.sortOrder),
      db
        .select()
        .from(steps)
        .where(eq(steps.recipeId, id))
        .orderBy(steps.sortOrder),
      db.select().from(recipeTags).where(eq(recipeTags.recipeId, id)),
      db
        .select()
        .from(photos)
        .where(eq(photos.recipeId, id))
        .orderBy(photos.sortOrder),
    ]);

  let tagRows: Tag[] = [];
  if (recipeTagRows.length > 0) {
    const tagIds = recipeTagRows.map((rt) => rt.tagId);
    tagRows = await db.select().from(tags).where(inArray(tags.id, tagIds));
  }

  return {
    ...recipe,
    ingredients: ingredientRows,
    steps: stepRows,
    tags: tagRows,
    photos: photoRows,
  };
}

export type CreateRecipeInput = {
  title: string;
  description?: string;
  category?: string;
  servings?: number;
  prepTimeMin?: number;
  cookTimeMin?: number;
  source?: string;
  notes?: string;
  ingredients: { amount?: string; unit?: string; name: string; note?: string }[];
  steps: { description: string }[];
  tagNames: string[];
};

export async function createRecipe(input: CreateRecipeInput): Promise<string> {
  const recipeId = generateId();

  await db.insert(recipes).values({
    id: recipeId,
    title: input.title,
    description: input.description ?? null,
    category: input.category ?? null,
    servings: input.servings ?? null,
    prepTimeMin: input.prepTimeMin ?? null,
    cookTimeMin: input.cookTimeMin ?? null,
    source: input.source ?? null,
    notes: input.notes ?? null,
  });

  if (input.ingredients.length > 0) {
    await db.insert(ingredients).values(
      input.ingredients.map((ing, i) => ({
        id: generateId(),
        recipeId,
        sortOrder: i,
        amount: ing.amount ?? null,
        unit: ing.unit ?? null,
        name: ing.name,
        note: ing.note ?? null,
      }))
    );
  }

  if (input.steps.length > 0) {
    await db.insert(steps).values(
      input.steps.map((s, i) => ({
        id: generateId(),
        recipeId,
        sortOrder: i,
        description: s.description,
      }))
    );
  }

  if (input.tagNames.length > 0) {
    await upsertTags(recipeId, input.tagNames);
  }

  return recipeId;
}

export async function updateRecipe(
  id: string,
  input: CreateRecipeInput
): Promise<void> {
  await db
    .update(recipes)
    .set({
      title: input.title,
      description: input.description ?? null,
      category: input.category ?? null,
      servings: input.servings ?? null,
      prepTimeMin: input.prepTimeMin ?? null,
      cookTimeMin: input.cookTimeMin ?? null,
      source: input.source ?? null,
      notes: input.notes ?? null,
    })
    .where(eq(recipes.id, id));

  await db.delete(ingredients).where(eq(ingredients.recipeId, id));
  await db.delete(steps).where(eq(steps.recipeId, id));
  await db.delete(recipeTags).where(eq(recipeTags.recipeId, id));

  if (input.ingredients.length > 0) {
    await db.insert(ingredients).values(
      input.ingredients.map((ing, i) => ({
        id: generateId(),
        recipeId: id,
        sortOrder: i,
        amount: ing.amount ?? null,
        unit: ing.unit ?? null,
        name: ing.name,
        note: ing.note ?? null,
      }))
    );
  }

  if (input.steps.length > 0) {
    await db.insert(steps).values(
      input.steps.map((s, i) => ({
        id: generateId(),
        recipeId: id,
        sortOrder: i,
        description: s.description,
      }))
    );
  }

  if (input.tagNames.length > 0) {
    await upsertTags(id, input.tagNames);
  }
}

export async function deleteRecipe(id: string): Promise<void> {
  await db.delete(ingredients).where(eq(ingredients.recipeId, id));
  await db.delete(steps).where(eq(steps.recipeId, id));
  await db.delete(recipeTags).where(eq(recipeTags.recipeId, id));
  await db.delete(photos).where(eq(photos.recipeId, id));
  await db.delete(recipes).where(eq(recipes.id, id));
}

async function upsertTags(recipeId: string, tagNames: string[]): Promise<void> {
  const existingTags = await db
    .select()
    .from(tags)
    .where(inArray(tags.name, tagNames));

  const existingTagMap = new Map(existingTags.map((t) => [t.name, t]));
  const newTagNames = tagNames.filter((n) => !existingTagMap.has(n));

  if (newTagNames.length > 0) {
    const newTagRows = newTagNames.map((name) => ({ id: generateId(), name }));
    await db.insert(tags).values(newTagRows);
    for (const t of newTagRows) existingTagMap.set(t.name, t);
  }

  const tagIds = tagNames
    .map((n) => existingTagMap.get(n)?.id)
    .filter(Boolean) as string[];

  if (tagIds.length > 0) {
    await db.insert(recipeTags).values(
      tagIds.map((tagId) => ({ recipeId, tagId }))
    );
  }
}

export async function getAllTags(): Promise<Tag[]> {
  return db.select().from(tags).orderBy(tags.name);
}
