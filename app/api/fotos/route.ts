import { NextRequest, NextResponse } from "next/server";
import { writeFile, mkdir } from "fs/promises";
import path from "path";
import sharp from "sharp";
import { getSessionFromRequest } from "@/lib/auth/session";
import { db } from "@/db";
import { photos } from "@/db/schema";
import { eq } from "drizzle-orm";
import { generateId } from "@/lib/utils";

const UPLOAD_DIR = process.env.UPLOAD_DIR ?? "./uploads";
const MAX_DIMENSION = 1500;

export async function POST(req: NextRequest) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const formData = await req.formData();
    const file = formData.get("file") as File | null;
    const recipeId = formData.get("recipeId") as string | null;
    const isCover = formData.get("isCover") === "true";

    if (!file || !recipeId) {
      return NextResponse.json(
        { error: "Datei und Rezept-ID erforderlich" },
        { status: 400 }
      );
    }

    const buffer = Buffer.from(await file.arrayBuffer());
    const resized = await sharp(buffer)
      .resize(MAX_DIMENSION, MAX_DIMENSION, { fit: "inside", withoutEnlargement: true })
      .jpeg({ quality: 85 })
      .toBuffer();

    const filename = `${generateId()}.jpg`;
    const uploadDir = path.resolve(UPLOAD_DIR);
    await mkdir(uploadDir, { recursive: true });
    await writeFile(path.join(uploadDir, filename), resized);

    if (isCover) {
      await db
        .update(photos)
        .set({ isCover: 0 })
        .where(eq(photos.recipeId, recipeId));
    }

    const photoId = generateId();
    await db.insert(photos).values({
      id: photoId,
      recipeId,
      filename,
      isCover: isCover ? 1 : 0,
      sortOrder: 0,
    });

    return NextResponse.json({ id: photoId, filename }, { status: 201 });
  } catch (error) {
    console.error("POST /api/fotos error:", error);
    return NextResponse.json(
      { error: "Fehler beim Hochladen des Fotos" },
      { status: 500 }
    );
  }
}
