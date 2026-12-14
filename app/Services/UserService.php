<?php

namespace App\Services;

use App\Accessors\UserAccessor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserService
{
    public function __construct(
        protected UserAccessor $userAccessor,
        protected EntityCacheService $entityCache,
        protected EntityLogService $entityLog
    ) {
    }

    /**
     * Returnează toți utilizatorii cu listările lor pentru panoul de administrare, din cache.
     */
    public function getAllUsersWithListings(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_USERS,
            'all.with_listings',
            fn () => $this->userAccessor->getAllWithListings()
        );
    }

    /**
     * Returnează toți utilizatorii (ex. pentru selectoare/dropdown-uri), din cache.
     */
    public function getAllUsers(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_USERS,
            'all',
            fn () => $this->userAccessor->getAll()
        );
    }

    /**
     * Returnează utilizatorii non-admin eligibili ca furnizori, din cache.
     */
    public function getAllProviders(): Collection
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_USERS,
            'providers',
            fn () => $this->userAccessor->getAllProviders()
        );
    }

    /**
     * Găsește un utilizator după ID, din cache.
     */
    public function getUserById(int|string $id): ?User
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_USERS,
            "id.{$id}",
            fn () => $this->userAccessor->getById($id)
        );
    }

    /**
     * Returnează numărul total de utilizatori, din cache.
     */
    public function countUsers(): int
    {
        return $this->entityCache->remember(
            EntityCacheService::ENTITY_USERS,
            'count',
            fn () => $this->userAccessor->count()
        );
    }

    /**
     * Creează un utilizator nou din panoul de administrare.
     */
    public function createUser(array $data, ?int $actingUserId = null): User
    {
        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user = $this->userAccessor->create($data);
        $this->invalidateUsersCache([
            'action' => 'create',
            'user_id' => $user->id,
        ]);

        Log::info('Admin created user', [
            'created_user_id' => $user->id,
            'role' => $user->role,
            'acting_user_id' => $actingUserId,
        ]);
        $this->entityLog->info(EntityLogService::ENTITY_USER, 'created', $user->id, [
            'role' => $user->role,
            'email' => $user->email,
        ], $actingUserId);

        return $user;
    }

    /**
     * Actualizează un utilizator existent.
     */
    public function updateUser(int|string $id, array $data, ?int $actingUserId = null): bool
    {
        if (
            $actingUserId !== null
            && (int) $id === $actingUserId
            && array_key_exists('role', $data)
            && $data['role'] !== 'admin'
        ) {
            Log::warning('Admin attempted self-demotion', [
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'self_demote_blocked', $id, [], $actingUserId);
            return false;
        }

        if (array_key_exists('password', $data)) {
            if (empty($data['password'])) {
                unset($data['password']);
            } else {
                $data['password'] = Hash::make($data['password']);
            }
        }

        $updated = $this->userAccessor->update($id, $data);

        if ($updated) {
            $this->invalidateUsersCache([
                'action' => 'update',
                'user_id' => $id,
            ]);

            Log::info('Admin updated user', [
                'target_user_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_USER, 'updated', $id, [
                'updated_fields' => array_keys($data),
            ], $actingUserId);
        } else {
            Log::warning('Admin user update failed: user not found', [
                'target_user_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
        }

        return $updated;
    }

    /**
     * Șterge un utilizator (interzice auto-ștergerea).
     */
    public function deleteUser(int|string $id, ?int $actingUserId = null): bool
    {
        if ($actingUserId !== null && (int) $id === $actingUserId) {
            Log::warning('Admin attempted self-deletion', [
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'self_delete_blocked', $id, [], $actingUserId);
            return false;
        }

        $targetUser = $this->userAccessor->getById($id);
        $targetUser?->tokens()->delete();

        $deleted = $this->userAccessor->delete($id);

        if ($deleted) {
            $this->invalidateUsersCache([
                'action' => 'delete',
                'user_id' => $id,
            ]);

            Log::warning('Admin deleted user', [
                'target_user_id' => $id,
                'acting_user_id' => $actingUserId,
            ]);
            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'deleted', $id, [], $actingUserId);
        }

        return $deleted;
    }

    /**
     * Înregistrează un utilizator nou prin API.
     */
    public function registerUser(array $data): User
    {
        $user = $this->userAccessor->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'city' => $data['city'] ?? null,
            'phone' => $data['phone'] ?? null,
            'role' => 'user',
        ]);
        $this->invalidateUsersCache([
            'action' => 'register_api',
            'user_id' => $user->id,
        ]);

        Log::info('User registered via API', ['user_id' => $user->id]);
        $this->entityLog->info(EntityLogService::ENTITY_USER, 'registered_api', $user->id, [
            'email' => $user->email,
        ], $user->id);

        return $user;
    }

    /**
     * Înregistrează un utilizator nou din formularul web (Breeze).
     */
    public function registerWebUser(array $data): User
    {
        $user = $this->userAccessor->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $this->invalidateUsersCache([
            'action' => 'web_registered',
            'user_id' => $user->id,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_USER, 'registered_web', $user->id, [
            'email' => $user->email,
        ], $user->id);

        return $user;
    }

    /**
     * Actualizează profilul utilizatorului autentificat.
     */
    public function updateProfile(int|string $userId, array $data): ?User
    {
        $user = $this->userAccessor->updateProfile($userId, $data);
        if (!$user) {
            return null;
        }

        $this->invalidateUsersCache([
            'action' => 'profile_updated',
            'user_id' => $user->id,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_USER, 'profile_updated', $user->id, [
            'updated_fields' => array_keys($data),
        ], $user->id);

        return $user;
    }

    /**
     * Actualizează parola utilizatorului (cu invalidare cache și logare structurată).
     */
    public function updatePassword(int|string $userId, string $plainPassword, bool $regenerateRememberToken = false): bool
    {
        $rememberToken = $regenerateRememberToken ? Str::random(60) : null;
        $updated = $this->userAccessor->updatePassword($userId, Hash::make($plainPassword), $rememberToken);

        if ($updated) {
            if ($regenerateRememberToken) {
                $this->userAccessor->getById($userId)?->tokens()->delete();
            }

            $this->invalidateUsersCache([
                'action' => $regenerateRememberToken ? 'password_reset' : 'password_updated',
                'user_id' => $userId,
            ]);

            $this->entityLog->info(
                EntityLogService::ENTITY_USER,
                $regenerateRememberToken ? 'password_reset' : 'password_updated',
                $userId,
                [],
                (int) $userId
            );
        }

        return $updated;
    }

    /**
     * Șterge propriul cont al utilizatorului autentificat.
     */
    public function deleteProfile(int|string $userId, ?string $email = null): bool
    {
        $user = $this->userAccessor->getById($userId);
        if ($user && $user->role === 'admin') {
            Log::warning('Admin attempted profile self-deletion', ['user_id' => $userId]);
            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'self_delete_blocked', $userId, [], (int) $userId);
            return false;
        }

        $user?->tokens()->delete();
        $deleted = $this->userAccessor->delete($userId);

        if ($deleted) {
            $this->invalidateUsersCache([
                'action' => 'profile_deleted',
                'user_id' => $userId,
            ]);

            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'profile_deleted', $userId, [
                'email' => $email,
            ], (int) $userId);
        }

        return $deleted;
    }

    /**
     * Invalidează cache-ul pentru utilizatori și entitățile dependente.
     */
    public function invalidateUsersCache(array $context = []): void
    {
        $this->entityCache->invalidate(EntityCacheService::ENTITY_USERS, $context);
    }

    /**
     * Autentifică un utilizator după email și parolă pentru API.
     */
    public function authenticateUser(string $email, string $password): ?User
    {
        $user = $this->userAccessor->getByEmail($email);
        if (!$user || !Hash::check($password, $user->password)) {
            Log::warning('Failed API login attempt', ['email' => $email]);
            $this->entityLog->warning(EntityLogService::ENTITY_USER, 'login_failed_api', null, [
                'email' => $email,
            ]);
            return null;
        }

        Log::info('User authenticated via API', ['user_id' => $user->id]);
        $this->entityLog->info(EntityLogService::ENTITY_USER, 'authenticated_api', $user->id, [
            'email' => $user->email,
        ], $user->id);

        return $user;
    }

    /**
     * Marchează email-ul utilizatorului ca verificat și invalidează cache-ul.
     */
    public function markEmailAsVerified(User $user): bool
    {
        $marked = $user->markEmailAsVerified();
        if ($marked) {
            $this->invalidateUsersCache([
                'action' => 'email_verified',
                'user_id' => $user->id,
            ]);
            $this->entityLog->info(EntityLogService::ENTITY_USER, 'email_verified', $user->id, [], $user->id);
        }

        return $marked;
    }

    /**
     * Returnează ruta de destinație după autentificare în funcție de rolul utilizatorului.
     */
    public function homeRouteFor(?User $user): string
    {
        return $user?->role === 'admin' ? 'admin.dashboard' : 'home';
    }
}
