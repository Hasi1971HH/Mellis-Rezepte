import { NextRequest, NextResponse } from "next/server";
import { getSessionFromRequest } from "@/lib/auth/session";
import { generateRecipeImage } from "@/lib/ai/generate-image";
import { getRecipe } from "@/lib/db/recipes";
import { db } from "@/db";
import { photos } from "@/db/schema";
import { eq } from "drizzle-orm";
import { generateId } from "@/lib/utils";
import { writeFile, mkdir } from "fs/promises";
import path from "path";

const UPLOAD_DIR = process.env.UPLOAD_DIR ?? "./uploads";

export async function POST(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> }
) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const { id } = await params;
    const recipe = await getRecipe(id);
    if (!recipe) {
      return NextResponse.json({ error: "Rezept nicht gefunden" }, { status: 404 });
    }

    const imageUrl = await generateRecipeImage(recipe.title, recipe.category);

    // Download the generated image and save it locally
    const imageResponse = await fetch(imageUrl);
    if (!imageResponse.ok) throw new Error("Bild konnte nicht heruntergeladen werden");

    const buffer = Buffer.from(await imageResponse.arrayBuffer());
    const filename = `${generateId()}.jpg`;
    const uploadDir = path.resolve(UPLOAD_DIR);
    await mkdir(uploadDir, { recursive: true });
    await writeFile(path.join(uploadDir, filename), buffer);

    // Set as cover photo (remove existing cover first)
    await db.update(photos).set({ isCover: 0 }).where(eq(photos.recipeId, id));

    const photoId = generateId();
    await db.insert(photos).values({
      id: photoId,
      recipeId: id,
      filename,
      isCover: 1,
      sortOrder: 0,
    });

    return NextResponse.json({ id: photoId, filename });
  } catch (error) {
    console.error("POST /api/rezepte/[id]/bild-generieren error:", error);
    return NextResponse.json(
      { error: "Fehler beim Generieren des Bildes. Bitte versuche es erneut." },
      { status: 500 }
    );
  }
}
