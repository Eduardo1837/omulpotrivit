@props([
    'id' => 'deleteListingModal',
    'mode' => 'api', // 'api' or 'form'
    'title' => 'Confirmă ștergerea permanentă',
    'subtitle' => 'Această acțiune nu poate fi anulată.',
    'confirmWord' => 'delete',
    'confirmHandler' => 'confirmPermanentDelete()',
    'closeHandler' => 'closeDeleteModal()',
])

<div id="{{ $id }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl shadow-xl border border-gray-200 max-w-md w-full p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">{{ $title }}</h3>
                <p class="text-xs text-gray-500">{{ $subtitle }}</p>
            </div>
        </div>

        <p class="text-sm text-gray-700 mb-3">
            Ești pe cale să ștergi anunțul: <strong id="deleteModalListingTitle" class="text-gray-900"></strong>.
        </p>
        <p class="text-xs text-gray-600 mb-3">
            Tastează <code class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-bold">{{ $confirmWord }}</code> mai jos pentru a confirma:
        </p>

        @if($mode === 'form')
            <form id="deleteListingForm" method="POST" action="">
                @csrf
                @method('DELETE')
                <input type="text"
                       id="deleteConfirmInput"
                       name="confirm_delete"
                       autocomplete="off"
                       placeholder="Tastează {{ $confirmWord }}"
                       class="w-full rounded-lg border-gray-300 text-sm focus:border-rose-500 focus:ring-rose-500 mb-4">

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="{{ $closeHandler }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">
                        Anulează
                    </button>
                    <button type="submit" id="deleteConfirmSubmit" disabled class="px-4 py-2 rounded-lg text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed transition">
                        Șterge
                    </button>
                </div>
            </form>
        @else
            <input type="text"
                   id="deleteConfirmInput"
                   autocomplete="off"
                   placeholder="Tastează {{ $confirmWord }}"
                   class="w-full rounded-lg border-gray-300 text-sm focus:border-rose-500 focus:ring-rose-500 mb-4">

            <div class="flex items-center justify-end gap-2">
                <button type="button" onclick="{{ $closeHandler }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-700 bg-gray-100 hover:bg-gray-200 transition">
                    Anulează
                </button>
                <button type="button" id="deleteConfirmSubmit" disabled onclick="{{ $confirmHandler }}" class="px-4 py-2 rounded-lg text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed transition">
                    Șterge
                </button>
            </div>
        @endif
    </div>
</div>
