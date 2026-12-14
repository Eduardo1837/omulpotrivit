@props([
    'listing',
    'showImage' => true,
])

@php
    $id = $listing->id;
    $title = $listing->title;
    $description = $listing->description;
    $priceFormatted = $listing->priceFormatted ?? (number_format((float) ($listing->price ?? 0), 2) . ' RON');
    $priceType = $listing->priceType ?? 'fix';
    $city = $listing->city ?? 'Nespecificat';
    $categoryName = $listing->categoryName ?? ($listing->category->name ?? 'Fără categorie');
    $isFeatured = (bool) ($listing->isFeatured ?? $listing->is_featured ?? false);
    $imageUrl = $listing->imageUrl ?? null;
    if (!$imageUrl && method_exists($listing, 'relationLoaded') && $listing->relationLoaded('images') && $listing->images->isNotEmpty()) {
        $imageUrl = asset('storage/' . $listing->images->first()->path);
    }
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl shadow-sm hover:shadow-md transition border overflow-hidden flex flex-col justify-between ' . ($isFeatured ? 'border-amber-300 ring-1 ring-amber-200' : 'border-gray-100')]) }}>
    @if($showImage && $imageUrl)
        <a href="{{ route('listings.details', $id) }}" class="block h-44 bg-gray-100 overflow-hidden">
            <img src="{{ $imageUrl }}" alt="{{ $title }}" class="w-full h-full object-cover hover:scale-105 transition duration-300">
        </a>
    @endif

    <div class="p-6 flex-1 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between gap-2 mb-3">
                <x-badge variant="indigo">{{ $categoryName }}</x-badge>
                @if($isFeatured)
                    <x-badge variant="amber">★ Promovat</x-badge>
                @endif
            </div>

            <h3 class="text-lg font-bold text-gray-900 mb-2 line-clamp-2">
                <a href="{{ route('listings.details', $id) }}" class="hover:text-indigo-600 transition">
                    {{ $title }}
                </a>
            </h3>

            <p class="text-sm text-gray-600 line-clamp-3 mb-4">
                {{ \Illuminate\Support\Str::limit($description, 130) }}
            </p>
        </div>

        <div class="pt-4 border-t border-gray-100 flex items-center justify-between gap-2">
            <div>
                <div class="text-base font-extrabold text-indigo-600">{{ $priceFormatted }}</div>
                <div class="text-xs text-gray-500">{{ $priceType }} • {{ $city }}</div>
            </div>
            <a href="{{ route('listings.details', $id) }}"
               class="inline-flex items-center px-3.5 py-2 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">
                Detalii &rarr;
            </a>
        </div>
    </div>
</div>
