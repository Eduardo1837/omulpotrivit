<x-validation-errors />

<div class="mb-4">
    <x-input-label for="name" value="Nume Categorie" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $category?->name)" required />
</div>

<div class="mb-4">
    <x-input-label for="description" value="Descriere" />
    <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $category?->description) }}</textarea>
</div>

<div class="mb-4">
    <x-input-label for="parent_id" value="Categorie Părinte (opțional)" />
    <select id="parent_id" name="parent_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <option value="">-- Fără categorie părinte --</option>
        @foreach($categories as $parent)
            <option value="{{ $parent->id }}" @selected(old('parent_id', $category?->parent_id) == $parent->id)>
                {{ $parent->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="flex items-center gap-4 mt-6 pt-4 border-t border-gray-100">
    <x-primary-button>
        {{ $submitLabel }}
    </x-primary-button>
    <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center text-sm font-semibold text-gray-600 hover:text-gray-900 transition">
        &larr; Înapoi la Categorii
    </a>
</div>
