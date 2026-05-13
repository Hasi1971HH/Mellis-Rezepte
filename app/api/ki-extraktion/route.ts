import { NextRequest, NextResponse } from "next/server";
import sharp from "sharp";
import { extractRecipeFromImage } from "@/lib/ai/extract-recipe";
import { getSessionFromRequest } from "@/lib/auth/session";

export async function POST(req: NextRequest) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const formData = await req.formData();
    const file = formData.get("file") as File | null;

    if (!file) {
      return NextResponse.json({ error: "Kein Bild angegeben" }, { status: 400 });
    }

    const buffer = Buffer.from(await file.arrayBuffer());
    const resized = await sharp(buffer)
      .resize(1500, 1500, { fit: "inside", withoutEnlargement: true })
      .jpeg({ quality: 85 })
      .toBuffer();

    const base64 = resized.toString("base64");
    const recipe = await extractRecipeFromImage(base64, "image/jpeg");

    return NextResponse.json(recipe);
  } catch (error) {
    console.error("POST /api/ki-extraktion error:", error);
    return NextResponse.json(
      {
        error:
          "Das Bild konnte nicht erkannt werden. Bitte versuche es mit einem schärferen Foto.",
      },
      { status: 422 }
    );
  }
}
