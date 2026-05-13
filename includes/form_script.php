<?php
function render_recipe_form(?array $recipe, array $all_tags): void {
    $is_edit = $recipe !== null;
    $id = $recipe['id'] ?? '';
    $tags_json = json_encode($recipe['tags'] ?? []);
    $all_tags_json = json_encode($all_tags);
    $ingredients_json = json_encode(
        array_map(fn($i) => [
            'amount' => $i['amount'] ?? '',
            'unit'   => $i['unit'] ?? '',
            'name'   => $i['name'],
            'note'   => $i['note'] ?? '',
        ], $recipe['ingredients'] ?? [])
    );
    $steps_json = json_encode(
        array_map(fn($s) => $s['description'], $recipe['steps'] ?? [])
    );
    ?>
<div x-data="rezeptForm()" x-init="init()" class="px-4 py-4">

  <!-- Mode toggle (only for new recipes) -->
  <?php if (!$is_edit): ?>
  <div class="flex rounded-xl overflow-hidden border border-gray-200 bg-white mb-6">
    <button type="button" @click="mode='manual'"
            :class="mode==='manual' ? 'bg-[#c2440e] text-white' : 'text-gray-400'"
            class="flex-1 py-3 text-sm font-medium transition-colors">
      ✍️ Manuell
    </button>
    <button type="button" @click="mode='ai'"
            :class="mode==='ai' ? 'bg-[#c2440e] text-white' : 'text-gray-400'"
            class="flex-1 py-3 text-sm font-medium transition-colors">
      📷 Foto (KI)
    </button>
  </div>
  <?php endif; ?>

  <!-- AI Photo upload mode -->
  <?php if (!$is_edit): ?>
  <div x-show="mode==='ai'" x-cloak class="space-y-4 mb-6">
    <input type="file" id="ai-file" accept="image/*" capture="environment" class="hidden"
           @change="aiPreview($event)">

    <template x-if="!aiImg">
      <label for="ai-file"
             class="flex flex-col items-center justify-center gap-3 w-full h-48 rounded-2xl border-2 border-dashed border-gray-200 bg-white cursor-pointer active:bg-gray-50">
        <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <div class="text-center">
          <p class="text-sm font-medium text-gray-600">Foto aufnehmen oder auswählen</p>
          <p class="text-xs text-gray-400 mt-1">Handschriftlich oder gedruckt</p>
        </div>
      </label>
    </template>

    <template x-if="aiImg">
      <div class="space-y-3">
        <div class="relative rounded-2xl overflow-hidden aspect-[4/3] bg-gray-100">
          <img :src="aiImg" class="w-full h-full object-contain">
          <button type="button" @click="aiImg=null; aiFile=null"
                  class="absolute top-2 right-2 w-8 h-8 bg-black/60 rounded-full flex items-center justify-center text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
        <div x-show="aiError" class="p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700" x-text="aiError"></div>
        <button type="button" @click="kiExtrahieren()"
                :disabled="aiLoading"
                class="w-full py-3.5 rounded-xl bg-[#c2440e] text-white font-semibold text-sm flex items-center justify-center gap-2 disabled:opacity-60 active:bg-[#a0370b] transition-colors">
          <template x-if="aiLoading">
            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
          </template>
          <span x-text="aiLoading ? 'KI analysiert das Rezept…' : 'Rezept erkennen'"></span>
        </button>
      </div>
    </template>
  </div>
  <?php endif; ?>

  <!-- Manual form -->
  <div x-show="mode==='manual'">
    <form @submit.prevent="speichern()" class="space-y-6">

      <!-- Basic info -->
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-semibold mb-1.5">Titel *</label>
          <input type="text" x-model="form.title" required placeholder="z.B. Schokoladenkuchen"
                 class="input">
        </div>
        <div>
          <label class="block text-sm font-semibold mb-1.5">Beschreibung</label>
          <textarea x-model="form.description" rows="2" placeholder="Kurze Beschreibung…"
                    class="input resize-none"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-semibold mb-1.5">Kategorie</label>
            <select x-model="form.category" class="input">
              <option value="">— auswählen —</option>
              <?php foreach (CATEGORIES as $cat): ?>
              <option value="<?= h($cat) ?>"><?= h($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1.5">Portionen</label>
            <input type="number" x-model="form.servings" min="1" placeholder="4" class="input">
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-semibold mb-1.5">Vorbereitung (Min.)</label>
            <input type="number" x-model="form.prep_time_min" min="0" placeholder="15" class="input">
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1.5">Kochen (Min.)</label>
            <input type="number" x-model="form.cook_time_min" min="0" placeholder="30" class="input">
          </div>
        </div>
      </div>

      <!-- Ingredients -->
      <div>
        <h2 class="text-base font-bold mb-3 text-[#c2440e]">Zutaten</h2>
        <div class="space-y-2">
          <template x-for="(ing, i) in form.ingredients" :key="i">
            <div class="flex gap-2 items-center">
              <input type="text" x-model="ing.amount" placeholder="Menge" inputmode="decimal"
                     class="input w-16 shrink-0 !px-2">
              <select x-model="ing.unit" class="input w-20 shrink-0 !px-1">
                <option value="">—</option>
                <option>g</option><option>kg</option><option>ml</option><option>l</option>
                <option>TL</option><option>EL</option><option>Stück</option>
                <option>Prise</option><option>Bund</option><option>Scheibe</option>
                <option>Dose</option><option>Packung</option>
              </select>
              <input type="text" x-model="ing.name" placeholder="Zutat *" required
                     class="input flex-1 min-w-0">
              <button type="button" @click="form.ingredients.splice(i,1)"
                      class="p-2.5 text-red-400 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </button>
            </div>
          </template>
        </div>
        <button type="button" @click="form.ingredients.push({amount:'',unit:'',name:'',note:''})"
                class="flex items-center gap-2 text-sm text-[#c2440e] font-medium py-2 mt-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
          </svg>
          Zutat hinzufügen
        </button>
      </div>

      <!-- Steps -->
      <div>
        <h2 class="text-base font-bold mb-3 text-[#c2440e]">Zubereitung</h2>
        <div class="space-y-3">
          <template x-for="(step, i) in form.steps" :key="i">
            <div class="flex gap-2 items-start">
              <div class="w-7 h-7 rounded-full bg-[#c2440e] text-white text-xs font-bold flex items-center justify-center shrink-0 mt-2.5"
                   x-text="i+1"></div>
              <textarea x-model="form.steps[i]" :placeholder="'Schritt '+(i+1)+' beschreiben…'" rows="2"
                        class="input flex-1 resize-none leading-relaxed"></textarea>
              <button type="button" @click="form.steps.splice(i,1)"
                      class="p-2.5 text-red-400 shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </button>
            </div>
          </template>
        </div>
        <button type="button" @click="form.steps.push('')"
                class="flex items-center gap-2 text-sm text-[#c2440e] font-medium py-2 mt-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
          </svg>
          Schritt hinzufügen
        </button>
      </div>

      <!-- Tags -->
      <div>
        <label class="block text-sm font-semibold mb-1.5">Tags</label>
        <div class="flex flex-wrap gap-2 p-2 border border-gray-200 rounded-xl bg-white min-h-[44px] focus-within:border-[#c2440e]">
          <template x-for="(tag, i) in form.tags" :key="i">
            <span class="flex items-center gap-1 bg-orange-100 text-orange-800 text-xs font-medium px-2 py-1 rounded-full">
              <span x-text="tag"></span>
              <button type="button" @click="form.tags.splice(i,1)" class="hover:text-orange-600">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              </button>
            </span>
          </template>
          <input type="text" x-model="tagInput" @keydown.enter.prevent="addTag()"
                 @keydown.comma.prevent="addTag()" @blur="if(tagInput.trim()) addTag()"
                 :placeholder="form.tags.length===0 ? 'Tags eingeben (Enter)…' : ''"
                 class="flex-1 min-w-[120px] text-sm outline-none bg-transparent py-0.5">
        </div>
        <!-- Tag suggestions -->
        <template x-if="tagSuggestions.length > 0">
          <div class="flex flex-wrap gap-2 mt-2">
            <template x-for="s in tagSuggestions" :key="s">
              <button type="button" @click="form.tags.push(s)"
                      class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded-full hover:bg-gray-200 transition-colors"
                      x-text="'+ '+s"></button>
            </template>
          </div>
        </template>
      </div>

      <!-- Source + Notes -->
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-semibold mb-1.5">Quelle</label>
          <input type="text" x-model="form.source" placeholder="z.B. Mama, Chefkoch, …" class="input">
        </div>
        <div>
          <label class="block text-sm font-semibold mb-1.5">Notizen</label>
          <textarea x-model="form.notes" rows="3" placeholder="Tipps, Variationen, Hinweise…"
                    class="input resize-none"></textarea>
        </div>
      </div>

      <!-- Error -->
      <div x-show="formError" class="p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700"
           x-text="formError"></div>

      <!-- Submit -->
      <button type="submit" :disabled="saving || !form.title.trim()"
              class="btn-primary !py-4 text-base disabled:opacity-50">
        <span x-text="saving ? 'Wird gespeichert…' : (isEdit ? 'Änderungen speichern' : 'Rezept speichern')"></span>
      </button>

    </form>
  </div>
</div>

<!-- Toast -->
<div id="toast" class="fixed top-4 left-0 right-0 z-50 flex justify-center pointer-events-none px-4 hidden">
  <div id="toast-msg" class="max-w-sm w-full px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium bg-green-600"></div>
</div>

<script>
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  const m = document.getElementById('toast-msg');
  m.textContent = msg;
  m.className = 'max-w-sm w-full px-4 py-3 rounded-xl shadow-lg text-white text-sm font-medium '
    + (type==='error' ? 'bg-red-600' : type==='info' ? 'bg-gray-700' : 'bg-green-600');
  t.classList.remove('hidden');
  setTimeout(() => t.classList.add('hidden'), 3500);
}

function rezeptForm() {
  return {
    isEdit: <?= $is_edit ? 'true' : 'false' ?>,
    editId: <?= json_encode($id) ?>,
    mode: 'manual',
    saving: false,
    formError: '',
    tagInput: '',
    aiImg: null,
    aiFile: null,
    aiLoading: false,
    aiError: '',
    allTags: <?= $all_tags_json ?>,
    form: {
      title: <?= json_encode($recipe['title'] ?? '') ?>,
      description: <?= json_encode($recipe['description'] ?? '') ?>,
      category: <?= json_encode($recipe['category'] ?? '') ?>,
      servings: <?= json_encode($recipe['servings'] ?? '') ?>,
      prep_time_min: <?= json_encode($recipe['prep_time_min'] ?? '') ?>,
      cook_time_min: <?= json_encode($recipe['cook_time_min'] ?? '') ?>,
      source: <?= json_encode($recipe['source'] ?? '') ?>,
      notes: <?= json_encode($recipe['notes'] ?? '') ?>,
      ingredients: <?= $ingredients_json ?>,
      steps: <?= $steps_json ?>,
      tags: <?= $tags_json ?>,
    },
    init() {},
    get tagSuggestions() {
      return this.allTags
        .filter(t => !this.form.tags.includes(t) && t.toLowerCase().includes(this.tagInput.toLowerCase()))
        .slice(0, 5);
    },
    addTag() {
      const t = this.tagInput.trim().replace(/,$/, '');
      if (t && !this.form.tags.includes(t)) this.form.tags.push(t);
      this.tagInput = '';
    },
    aiPreview(event) {
      const file = event.target.files[0];
      if (!file) return;
      this.aiFile = file;
      this.aiImg = URL.createObjectURL(file);
      this.aiError = '';
    },
    async kiExtrahieren() {
      if (!this.aiFile) return;
      this.aiLoading = true;
      this.aiError = '';
      const fd = new FormData();
      fd.append('file', this.aiFile);
      try {
        const res = await fetch('/api/ki-extraktion.php', { method: 'POST', body: fd });
        const d = await res.json();
        if (!res.ok) throw new Error(d.error || 'Fehler');
        // Fill form with extracted data
        this.form.title = d.titel || '';
        this.form.description = d.beschreibung || '';
        this.form.category = d.kategorie || '';
        this.form.servings = d.portionen || '';
        this.form.prep_time_min = d.zubereitungszeit_min || '';
        this.form.cook_time_min = d.kochzeit_min || '';
        this.form.notes = d.notizen || '';
        this.form.ingredients = (d.zutaten || []).map(z => ({
          amount: z.menge || '', unit: z.einheit || '', name: z.name, note: z.hinweis || ''
        }));
        this.form.steps = d.schritte || [];
        this.form.tags = d.tags || [];
        this.mode = 'manual';
        showToast('Rezept erkannt! Bitte prüfen.', 'info');
      } catch(e) {
        this.aiError = e.message;
      } finally {
        this.aiLoading = false;
      }
    },
    async speichern() {
      this.saving = true;
      this.formError = '';
      try {
        const payload = {
          ...this.form,
          id: this.editId || null,
        };
        const res = await fetch('/api/speichern.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify(payload),
        });
        const d = await res.json();
        if (!res.ok) throw new Error(d.error || 'Fehler');
        showToast(this.isEdit ? 'Änderungen gespeichert!' : 'Rezept erstellt!');
        setTimeout(() => location.href = '/rezept.php?id=' + d.id, 800);
      } catch(e) {
        this.formError = e.message;
        this.saving = false;
      }
    },
  };
}
</script>
    <?php
}
