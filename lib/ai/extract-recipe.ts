const EXTRACTION_PROMPT = `Du bist ein Assistent, der Rezepte aus Fotos extrahiert.
Analysiere das Bild und extrahiere das Rezept in folgendem JSON-Format.
Antworte NUR mit dem JSON-Objekt, kein anderer Text.

{
  "titel": "string",
  "beschreibung": "string oder null",
  "kategorie": "Hauptgericht | Vorspeise | Dessert | Frühstück | Snack | Getränk | Beilage | Salat | Suppe | Backen | Sonstiges",
  "portionen": "Zahl oder null",
  "zubereitungszeit_min": "Zahl oder null",
  "kochzeit_min": "Zahl oder null",
  "zutaten": [
    {
      "menge": "string oder null",
      "einheit": "string oder null",
      "name": "string",
      "hinweis": "string oder null"
    }
  ],
  "schritte": ["string"],
  "tags": ["string"],
  "notizen": "string oder null"
}

Wichtige Regeln:
- Behalte alle Originalmengen und Einheiten bei (z.B. "1 Prise", "etwas", "nach Geschmack")
- Behalte die Sprache des Originals (meistens Deutsch)
- Trenne Zutaten und Mengen sorgfältig
- Nummeriere Schritte NICHT (die App macht das selbst)
- Falls etwas unklar ist, schätze vernünftig`;

export type ExtractedRecipe = {
  titel: string;
  beschreibung: string | null;
  kategorie: string;
  portionen: number | null;
  zubereitungszeit_min: number | null;
  kochzeit_min: number | null;
  zutaten: {
    menge: string | null;
    einheit: string | null;
    name: string;
    hinweis: string | null;
  }[];
  schritte: string[];
  tags: string[];
  notizen: string | null;
};

export async function extractRecipeFromImage(
  base64Image: string,
  mimeType: string = "image/jpeg"
): Promise<ExtractedRecipe> {
  const apiKey = process.env.OPENROUTER_API_KEY;
  if (!apiKey) throw new Error("OPENROUTER_API_KEY is not set");

  const response = await fetch(
    "https://openrouter.ai/api/v1/chat/completions",
    {
      method: "POST",
      headers: {
        Authorization: `Bearer ${apiKey}`,
        "Content-Type": "application/json",
        "HTTP-Referer": process.env.NEXT_PUBLIC_APP_URL ?? "http://localhost:3000",
        "X-Title": "Mellis Rezepte",
      },
      body: JSON.stringify({
        model: "google/gemini-2.0-flash",
        messages: [
          {
            role: "user",
            content: [
              { type: "text", text: EXTRACTION_PROMPT },
              {
                type: "image_url",
                image_url: { url: `data:${mimeType};base64,${base64Image}` },
              },
            ],
          },
        ],
        response_format: { type: "json_object" },
      }),
    }
  );

  if (!response.ok) {
    throw new Error(`OpenRouter error: ${response.status}`);
  }

  const data = await response.json();
  const content = data.choices?.[0]?.message?.content;

  if (!content) {
    throw new Error("Keine Antwort von der KI erhalten");
  }

  const parsed = typeof content === "string" ? JSON.parse(content) : content;
  return parsed as ExtractedRecipe;
}
