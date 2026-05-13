"use client";

interface Ingredient {
  id: string;
  amount: string;
  unit: string;
  name: string;
  note: string;
}

interface IngredientEditorProps {
  ingredients: Ingredient[];
  onChange: (ingredients: Ingredient[]) => void;
}

const UNITS = ["", "g", "kg", "ml", "l", "TL", "EL", "Stück", "Prise", "Bund", "Scheibe", "Dose", "Packung"];

function newIngredient(): Ingredient {
  return { id: Math.random().toString(36).slice(2), amount: "", unit: "", name: "", note: "" };
}

export default function IngredientEditor({ ingredients, onChange }: IngredientEditorProps) {
  function update(index: number, field: keyof Ingredient, value: string) {
    const updated = [...ingredients];
    updated[index] = { ...updated[index], [field]: value };
    onChange(updated);
  }

  function add() {
    onChange([...ingredients, newIngredient()]);
  }

  function remove(index: number) {
    onChange(ingredients.filter((_, i) => i !== index));
  }

  return (
    <div className="space-y-2">
      {ingredients.map((ing, i) => (
        <div key={ing.id} className="flex gap-2 items-start">
          <div className="flex gap-1 flex-1 min-w-0">
            <input
              type="text"
              inputMode="decimal"
              placeholder="Menge"
              value={ing.amount}
              onChange={(e) => update(i, "amount", e.target.value)}
              className="w-16 shrink-0 px-2 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
            />
            <select
              value={ing.unit}
              onChange={(e) => update(i, "unit", e.target.value)}
              className="w-20 shrink-0 px-1 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
            >
              {UNITS.map((u) => (
                <option key={u} value={u}>{u || "—"}</option>
              ))}
            </select>
            <input
              type="text"
              placeholder="Zutat *"
              required
              value={ing.name}
              onChange={(e) => update(i, "name", e.target.value)}
              className="flex-1 min-w-0 px-2 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)]"
            />
          </div>
          <button
            type="button"
            onClick={() => remove(i)}
            className="shrink-0 p-2.5 text-red-400 hover:text-red-600 transition-colors"
          >
            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      ))}

      <button
        type="button"
        onClick={add}
        className="flex items-center gap-2 text-sm text-[var(--primary)] font-medium py-2"
      >
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 4v16m8-8H4" />
        </svg>
        Zutat hinzufügen
      </button>
    </div>
  );
}

export { newIngredient };
export type { Ingredient };
