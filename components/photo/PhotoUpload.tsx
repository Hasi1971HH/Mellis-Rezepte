"use client";

import { useState, useRef } from "react";

interface UploadedPhoto {
  id: string;
  filename: string;
  isCover: boolean;
}

interface PhotoUploadProps {
  recipeId: string;
  existingPhotos?: UploadedPhoto[];
  onUpload?: (photo: UploadedPhoto) => void;
}

export default function PhotoUpload({ recipeId, existingPhotos = [], onUpload }: PhotoUploadProps) {
  const [photos, setPhotos] = useState<UploadedPhoto[]>(existingPhotos);
  const [uploading, setUploading] = useState(false);
  const inputRef = useRef<HTMLInputElement>(null);

  async function handleUpload(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file) return;

    setUploading(true);
    try {
      const formData = new FormData();
      formData.append("file", file);
      formData.append("recipeId", recipeId);
      formData.append("isCover", photos.length === 0 ? "true" : "false");

      const res = await fetch("/api/fotos", { method: "POST", body: formData });
      if (!res.ok) throw new Error("Upload fehlgeschlagen");

      const data = await res.json();
      const newPhoto: UploadedPhoto = {
        id: data.id,
        filename: data.filename,
        isCover: photos.length === 0,
      };
      setPhotos((prev) => [...prev, newPhoto]);
      onUpload?.(newPhoto);
    } catch {
      alert("Fehler beim Hochladen des Fotos");
    } finally {
      setUploading(false);
      if (inputRef.current) inputRef.current.value = "";
    }
  }

  return (
    <div className="space-y-3">
      {photos.length > 0 && (
        <div className="grid grid-cols-3 gap-2">
          {photos.map((p) => (
            <div key={p.id} className="relative aspect-square rounded-xl overflow-hidden bg-gray-100">
              <img
                src={`/api/uploads/${p.filename}`}
                alt="Foto"
                className="w-full h-full object-cover"
              />
              {p.isCover && (
                <span className="absolute bottom-1 left-1 text-[10px] bg-black/60 text-white px-1.5 py-0.5 rounded">
                  Cover
                </span>
              )}
            </div>
          ))}
        </div>
      )}

      <input
        ref={inputRef}
        type="file"
        accept="image/*"
        capture="environment"
        onChange={handleUpload}
        className="hidden"
        id="photo-upload-input"
      />

      <label
        htmlFor="photo-upload-input"
        className={`flex items-center justify-center gap-2 w-full py-3 rounded-xl border border-dashed border-[var(--border)] text-sm text-[var(--muted)] cursor-pointer active:bg-gray-50 transition-colors ${uploading ? "opacity-50 pointer-events-none" : ""}`}
      >
        <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        {uploading ? "Wird hochgeladen…" : "Foto hinzufügen"}
      </label>
    </div>
  );
}
