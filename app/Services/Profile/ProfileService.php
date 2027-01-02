<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ProfileService
{
    /** @param array<string, mixed> $data */
    public function update(User $user, array $data): User
    {
        $user->fill($data)->save();

        return $user->refresh();
    }

    public function changePassword(User $user, string $currentPassword, string $password): void
    {
        DB::transaction(function () use ($user, $currentPassword, $password): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            if (! Hash::check($currentPassword, $account->password)) {
                throw ValidationException::withMessages([
                    'current_password' => [__('validation.current_password')],
                ]);
            }

            $account->password = $password;
            $account->remember_token = null;
            if (! $account->save()) {
                throw new RuntimeException('Password update failed.');
            }

            $account->tokens()->delete();
        });
    }

    public function changeLanguage(User $user, string $language): User
    {
        return $this->update($user, ['preferred_language' => $language]);
    }

    public function uploadAvatar(User $user, UploadedFile $avatar): User
    {
        $newPath = $avatar->store('avatars', 'public');
        if ($newPath === false) {
            throw new RuntimeException('Unable to store avatar.');
        }

        try {
            $oldPath = DB::transaction(function () use ($user, $newPath): ?string {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);
                $previous = $account->avatar;
                $account->avatar = $newPath;
                if (! $account->save()) {
                    throw new RuntimeException('Avatar update failed.');
                }

                return $previous;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath && preg_match('~^avatars/[a-zA-Z0-9]+[.](?:jpe?g|png|webp)$~iD', $oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $user->refresh();
    }
}
