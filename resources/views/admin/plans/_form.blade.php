<x-validation-errors />

<div>
    <x-input-label for="name" value="Nume Plan" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full text-sm" :value="old('name', $plan?->name)" required placeholder="ex: Pro 14 Days" />
</div>

<div>
    <x-input-label for="description" value="Descriere Plan" />
    <textarea name="description"
              id="description"
              rows="3"
              placeholder="ex: Vizibilitate sporită timp de 14 zile pentru anunțurile tale..."
              class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('description', $plan?->description) }}</textarea>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="price" value="Preț" />
        <x-text-input id="price" name="price" type="number" step="0.01" min="0" class="mt-1 block w-full text-sm" :value="old('price', $plan?->price ?? '0.00')" required />
    </div>

    <div>
        <x-input-label for="currency" value="Monedă" />
        <select name="currency"
                id="currency"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
            <option value="RON" @selected(old('currency', $plan?->currency ?? 'RON') === 'RON')>RON</option>
            <option value="EUR" @selected(old('currency', $plan?->currency ?? 'RON') === 'EUR')>EUR</option>
        </select>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="durationDays" value="Durată Promovare (zile)" />
        <x-text-input id="durationDays" name="durationDays" type="number" min="0" class="mt-1 block w-full text-sm" :value="old('durationDays', $plan?->durationDays ?? 7)" required />
    </div>

    <div>
        <x-input-label for="maxItems" value="Limită Anunțuri Promovate" />
        <x-text-input id="maxItems" name="maxItems" type="number" min="1" class="mt-1 block w-full text-sm" :value="old('maxItems', $plan?->maxItems)" placeholder="Lasă gol pentru nelimitat" />
    </div>
</div>

<div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
    <a href="{{ route('admin.plans.index') }}" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
        Anulează
    </a>
    <x-primary-button>
        {{ $submitLabel }}
    </x-primary-button>
</div>
