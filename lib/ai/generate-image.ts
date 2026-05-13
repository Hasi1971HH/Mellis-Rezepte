export async function generateRecipeImage(
  title: string,
  category: string | null | undefined
): Promise<string> {
  const apiKey = process.env.OPENROUTER_API_KEY;
  if (!apiKey) throw new Error("OPENROUTER_API_KEY is not set");

  const categoryHint = category ? `, ${category}` : "";
  const prompt = `Food photography, appetizing ${title}${categoryHint}, natural lighting, on a wooden table, high quality, photorealistic, close-up, warm tones`;

  const response = await fetch(
    "https://openrouter.ai/api/v1/images/generations",
    {
      method: "POST",
      headers: {
        Authorization: `Bearer ${apiKey}`,
        "Content-Type": "application/json",
        "HTTP-Referer": process.env.NEXT_PUBLIC_APP_URL ?? "http://localhost:3000",
        "X-Title": "Mellis Rezepte",
      },
      body: JSON.stringify({
        model: "openai/dall-e-3",
        prompt,
        n: 1,
        size: "1024x1024",
        quality: "standard",
        response_format: "url",
      }),
    }
  );

  if (!response.ok) {
    const err = await response.text();
    throw new Error(`OpenRouter image error: ${response.status} ${err}`);
  }

  const data = await response.json();
  const url = data.data?.[0]?.url;

  if (!url) throw new Error("Kein Bild von der KI erhalten");
  return url;
}
