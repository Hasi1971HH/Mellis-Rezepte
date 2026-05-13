import { nanoid } from "nanoid";

export function generateId(): string {
  return nanoid();
}

export const CATEGORIES = [
  "Hauptgericht",
  "Vorspeise",
  "Dessert",
  "Frühstück",
  "Snack",
  "Getränk",
  "Beilage",
  "Salat",
  "Suppe",
  "Backen",
  "Sonstiges",
] as const;

export type Category = (typeof CATEGORIES)[number];

export function formatTime(minutes: number | null | undefined): string {
  if (!minutes) return "";
  if (minutes < 60) return `${minutes} Min.`;
  const h = Math.floor(minutes / 60);
  const m = minutes % 60;
  return m > 0 ? `${h} Std. ${m} Min.` : `${h} Std.`;
}

export function totalTime(
  prepMin: number | null | undefined,
  cookMin: number | null | undefined
): number {
  return (prepMin ?? 0) + (cookMin ?? 0);
}
