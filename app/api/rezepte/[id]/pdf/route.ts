import { NextRequest, NextResponse } from "next/server";
import { renderToBuffer } from "@react-pdf/renderer";
import { RecipePdf } from "@/lib/pdf/RecipePdf";
import { getRecipe } from "@/lib/db/recipes";
import React from "react";

export async function GET(
  _req: NextRequest,
  { params }: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await params;
    const recipe = await getRecipe(id);
    if (!recipe) {
      return NextResponse.json({ error: "Rezept nicht gefunden" }, { status: 404 });
    }

    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    const element = React.createElement(RecipePdf, { recipe }) as any;
    const buffer = await renderToBuffer(element);

    const safeName = recipe.title.replace(/[^a-zA-Z0-9äöüÄÖÜß\s-]/g, "").trim();
    const filename = `${safeName}.pdf`;

    return new Response(buffer as unknown as BodyInit, {
      headers: {
        "Content-Type": "application/pdf",
        "Content-Disposition": `inline; filename="${encodeURIComponent(filename)}"`,
        "Content-Length": buffer.byteLength.toString(),
      },
    });
  } catch (error) {
    console.error("GET /api/rezepte/[id]/pdf error:", error);
    return NextResponse.json(
      { error: "Fehler beim Erstellen des PDFs" },
      { status: 500 }
    );
  }
}
