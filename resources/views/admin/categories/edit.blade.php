<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Editare Categorie: ') }} {{ $category->name }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-admin-nav :breadcrumbs="['Categorii' => route('admin.categories.index'), 'Editare' => null]" />

            <div class="max-w-4xl bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200/80 p-6">
                <form action="{{ route('admin.categories.update', $category->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('admin.categories._form', ['category' => $category, 'categories' => $categories, 'submitLabel' => 'Salvează Modificările'])
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
