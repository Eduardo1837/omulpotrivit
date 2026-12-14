<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Adaugă Utilizator Nou') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Quick Sub-Navigation Between Sections -->
            <x-admin-nav :breadcrumbs="['Utilizatori' => route('admin.users.index'), 'Adaugă' => null]" />

            <div class="max-w-4xl">

            <x-validation-errors />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200/80 p-6">
                <form action="{{ route('admin.users.store') }}" method="POST">
                    @csrf
                    @include('admin.users._form', ['user' => null, 'submitLabel' => 'Creează Utilizator'])
                </form>
            </div>
            </div>
        </div>
    </div>
</x-app-layout>
