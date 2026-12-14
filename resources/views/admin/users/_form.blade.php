@php
    $editing = isset($user) && $user !== null;
@endphp

<div class="mb-4">
    <label for="name" class="block text-gray-700 font-bold mb-2 text-sm">Nume</label>
    <input type="text" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
</div>

<div class="mb-4">
    <label for="email" class="block text-gray-700 font-bold mb-2 text-sm">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email', $user->email ?? '') }}" required class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
</div>

@if(!$editing)
    <div class="mb-4">
        <label for="password" class="block text-gray-700 font-bold mb-2 text-sm">Parolă</label>
        <input type="password" id="password" name="password" required minlength="8" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
    </div>
@endif

<div class="mb-4">
    <label for="city" class="block text-gray-700 font-bold mb-2 text-sm">Oraș</label>
    <input type="text" id="city" name="city" value="{{ old('city', $user->city ?? '') }}" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
</div>

<div class="mb-4">
    <label for="role" class="block text-gray-700 font-bold mb-2 text-sm">Rol</label>
    <select id="role" name="role" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <option value="user" {{ old('role', $user->role ?? 'user') === 'user' ? 'selected' : '' }}>User</option>
        <option value="admin" {{ old('role', $user->role ?? 'user') === 'admin' ? 'selected' : '' }}>Admin</option>
    </select>
</div>

<div class="flex items-center gap-4 mt-6 pt-4 border-t border-gray-100">
    <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-5 rounded-lg text-sm shadow-sm transition">
        {{ $submitLabel ?? ($editing ? 'Salvează Modificările' : 'Creează Utilizator') }}
    </button>
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center text-sm font-semibold text-gray-600 hover:text-gray-900 transition">
        &larr; Înapoi la Utilizatori
    </a>
</div>
