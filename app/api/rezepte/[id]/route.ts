import { NextRequest, NextResponse } from "next/server";
import { getRecipe, updateRecipe, deleteRecipe } from "@/lib/db/recipes";
import { getSessionFromRequest } from "@/lib/auth/session";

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
    return NextResponse.json(recipe);
  } catch (error) {
    console.error("GET /api/rezepte/[id] error:", error);
    return NextResponse.json(
      { error: "Fehler beim Laden des Rezepts" },
      { status: 500 }
    );
  }
}

export async function PUT(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> }
) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const { id } = await params;
    const body = await req.json();
    await updateRecipe(id, body);
    return NextResponse.json({ success: true });
  } catch (error) {
    console.error("PUT /api/rezepte/[id] error:", error);
    return NextResponse.json(
      { error: "Fehler beim Aktualisieren des Rezepts" },
      { status: 500 }
    );
  }
}

export async function DELETE(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> }
) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const { id } = await params;
    await deleteRecipe(id);
    return NextResponse.json({ success: true });
  } catch (error) {
    console.error("DELETE /api/rezepte/[id] error:", error);
    return NextResponse.json(
      { error: "Fehler beim Löschen des Rezepts" },
      { status: 500 }
    );
  }
}
