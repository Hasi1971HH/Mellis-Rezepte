import { NextRequest, NextResponse } from "next/server";
import { listRecipes, createRecipe } from "@/lib/db/recipes";
import { getSessionFromRequest } from "@/lib/auth/session";

export async function GET(req: NextRequest) {
  try {
    const search = req.nextUrl.searchParams.get("search") ?? undefined;
    const data = await listRecipes(search);
    return NextResponse.json(data);
  } catch (error) {
    console.error("GET /api/rezepte error:", error);
    return NextResponse.json(
      { error: "Fehler beim Laden der Rezepte" },
      { status: 500 }
    );
  }
}

export async function POST(req: NextRequest) {
  if (!(await getSessionFromRequest(req))) {
    return NextResponse.json({ error: "Nicht angemeldet" }, { status: 401 });
  }

  try {
    const body = await req.json();
    const id = await createRecipe(body);
    return NextResponse.json({ id }, { status: 201 });
  } catch (error) {
    console.error("POST /api/rezepte error:", error);
    return NextResponse.json(
      { error: "Fehler beim Erstellen des Rezepts" },
      { status: 500 }
    );
  }
}
