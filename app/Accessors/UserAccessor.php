<?php

namespace App\Accessors;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;

class UserAccessor
{
    /**
     * Returnează toți utilizatorii împreună cu listările asociate (Eager Loading).
     */
    public function getAllWithListings(): Collection
    {
        return User::with([
            'listings' => fn ($q) => $q->where('status', '!=', 'deleted'),
        ])->get();
    }

    /**
     * Returnează toți utilizatorii (ordonați alfabetic după nume).
     */
    public function getAll(): Collection
    {
        return User::orderBy('name')->get();
    }

    /**
     * Returnează utilizatorii non-admin (furnizori eligibili), ordonați după nume.
     */
    public function getAllProviders(): Collection
    {
        return User::where('role', '!=', 'admin')->orderBy('name')->get();
    }

    /**
     * Găsește un utilizator după ID.
     */
    public function getById(int|string $id): ?User
    {
        return User::find($id);
    }

    /**
     * Găsește un utilizator după adresă de email.
     */
    public function getByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Returnează numărul total de utilizatori.
     */
    public function count(): int
    {
        return User::count();
    }

    /**
     * Creează un utilizator nou.
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Actualizează datele unui utilizator existent.
     */
    public function update(int|string $id, array $data): bool
    {
        $user = User::find($id);
        return $user ? $user->update($data) : false;
    }

    /**
     * Actualizează profilul utilizatorului și resetează email_verified_at dacă email-ul s-a schimbat.
     */
    public function updateProfile(int|string $id, array $data): ?User
    {
        $user = User::find($id);
        if (!$user) {
            return null;
        }

        $user->fill(Arr::only($data, ['name', 'email', 'phone', 'city', 'avatarUrl']));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return $user;
    }

    /**
     * Actualizează parola (și opțional remember_token) pentru un utilizator.
     */
    public function updatePassword(int|string $id, string $hashedPassword, ?string $rememberToken = null): bool
    {
        $user = User::find($id);
        if (!$user) {
            return false;
        }

        $attributes = ['password' => $hashedPassword];
        if ($rememberToken !== null) {
            $attributes['remember_token'] = $rememberToken;
        }

        return (bool) $user->forceFill($attributes)->save();
    }

    /**
     * Șterge un utilizator după ID.
     */
    public function delete(int|string $id): bool
    {
        return (bool) User::destroy($id);
    }
}
