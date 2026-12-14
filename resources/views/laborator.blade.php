<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Test Baza de Date - Laborator') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-8">
            <section>
                <h3 class="text-lg font-bold text-gray-800 mb-3">EAGER LOADING (with listings preîncărcate)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($categoriesEager as $cat)
                        <div class="bg-white rounded-xl border border-gray-200/80 shadow-sm p-4 flex items-center justify-between">
                            <span class="font-semibold text-gray-900">{{ $cat->name }}</span>
                            <x-badge variant="indigo">{{ $cat->listings->count() }} anunțuri</x-badge>
                        </div>
                    @endforeach
                </div>
            </section>

            <section>
                <h3 class="text-lg font-bold text-gray-800 mb-3">LAZY LOADING (listings încărcate la acces)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($categoriesLazy as $cat)
                        <div class="bg-white rounded-xl border border-gray-200/80 shadow-sm p-4 flex items-center justify-between">
                            <span class="font-semibold text-gray-900">{{ $cat->name }}</span>
                            <x-badge variant="gray">{{ $cat->listings->count() }} anunțuri</x-badge>
                        </div>
                    @endforeach
                </div>
            </section>

            <section>
                <h3 class="text-lg font-bold text-gray-800 mb-3">Anunțuri din categoria ID=1 (via ListingService)</h3>
                <div class="space-y-2">
                    @foreach($listingsFromCategory as $listing)
                        <div class="bg-white rounded-xl border border-gray-200/80 shadow-sm p-4 text-sm text-gray-800">
                            {{ $listing->title }}
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
