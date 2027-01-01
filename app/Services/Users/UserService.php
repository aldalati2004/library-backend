<?php

namespace App\Services\Users;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\QueryFilters\UserFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type UserStoreData array{first_name: string, last_name: string, phone: string, email?: string|null, avatar?: string|null, preferred_language?: string, password: string}
 */
class UserService
{
    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(UserFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()
            ->paginate(10)
            ->withQueryString();
    }

    public function getUserById(int $id): User
    {
        return User::query()->findOrFail($id);
    }

    /**
     * @param  UserStoreData  $data
     */
    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data) {

            $user = User::create($data);

            $user->assignRole('member');

            return $user->refresh();
        });
    }

    /**
     * @param  array{first_name?: string, last_name?: string, phone?: string, email?: string|null, avatar?: string|null, preferred_language?: string}  $data
     */
    public function updateUser(int $id, array $data): User
    {
        $user = $this->getUserById($id);

        $user->update($data);

        return $user->refresh();
    }

    public function deleteUser(int $id): void
    {
        $user = $this->getUserById($id);

        if ($user->hasRole('admin')) {
            throw new BusinessException(
                'Admin accounts cannot be deleted.',
                403
            );
        }

        $user->delete();
    }

    public function restoreUser(int $id): void
    {
        $user = User::onlyTrashed()->findOrFail($id);

        $user->restore();
    }

    public function resetPassword(int $id, string $password): void
    {
        DB::transaction(function () use ($id, $password): void {
            $user = User::lockForUpdate()->findOrFail($id);
            $user->password = $password;
            $user->remember_token = null;
            if (! $user->save()) {
                throw new \RuntimeException('Password update failed.');
            }

            $user->tokens()->delete();
        });
    }
}
