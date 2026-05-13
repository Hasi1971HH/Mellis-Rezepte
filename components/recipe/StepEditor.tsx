"use client";

interface Step {
  id: string;
  description: string;
}

interface StepEditorProps {
  steps: Step[];
  onChange: (steps: Step[]) => void;
}

function newStep(): Step {
  return { id: Math.random().toString(36).slice(2), description: "" };
}

export default function StepEditor({ steps, onChange }: StepEditorProps) {
  function update(index: number, value: string) {
    const updated = [...steps];
    updated[index] = { ...updated[index], description: value };
    onChange(updated);
  }

  function add() {
    onChange([...steps, newStep()]);
  }

  function remove(index: number) {
    onChange(steps.filter((_, i) => i !== index));
  }

  return (
    <div className="space-y-3">
      {steps.map((step, i) => (
        <div key={step.id} className="flex gap-2 items-start">
          <div className="w-7 h-7 rounded-full bg-[var(--primary)] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-2.5">
            {i + 1}
          </div>
          <textarea
            placeholder={`Schritt ${i + 1} beschreiben…`}
            required
            value={step.description}
            onChange={(e) => update(i, e.target.value)}
            rows={2}
            className="flex-1 px-3 py-2.5 rounded-lg border border-[var(--border)] text-sm bg-[var(--surface)] outline-none focus:border-[var(--primary)] resize-none leading-relaxed"
          />
          <button
            type="button"
            onClick={() => remove(i)}
            className="shrink-0 p-2.5 text-red-400 hover:text-red-600 transition-colors mt-0.5"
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
        Schritt hinzufügen
      </button>
    </div>
  );
}

export { newStep };
export type { Step };
