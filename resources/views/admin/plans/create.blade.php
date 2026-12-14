<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Admin - Adaugă Plan de Promovare') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-admin-nav :breadcrumbs="['Planuri Pro' => route('admin.plans.index'), 'Adaugă Plan' => null]" />

            <div class="max-w-3xl bg-white overflow-hidden shadow-sm sm:rounded-xl border border-gray-200/80 p-6">
                <form action="{{ route('admin.plans.store') }}" method="POST" class="space-y-5">
                    @csrf
                    @include('admin.plans._form', ['plan' => null, 'submitLabel' => 'Salvează Planul'])
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
