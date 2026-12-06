<?php

namespace App\Services\Users;

use App\Exceptions\BusinessException;
use App\Models\User;
use App\QueryFilters\UserFilter;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function paginate(UserFilter $filters)
    {
        return $filters->apply()
            ->paginate(10)
            ->withQueryString();
    }

    public function getUserById(int $id): User
    {
        return User::query()->findOrFail($id);
    }

    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data) {

            $user = User::create($data);

            $user->assignRole('member');

            return $user->refresh();
        });
    }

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
        $user = $this->getUserById($id);

        $user->update([
            'password' => $password,
        ]);
    }
}
