<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\AvatarUploadRequest;
use App\Http\Requests\User\ChangeLanguageRequest;
use App\Http\Requests\User\ChangePasswordRequest;
use App\Http\Requests\User\ProfileUpdateRequest;
use App\Http\Resources\User\ProfileResource;
use App\Services\Profile\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles) {}

    public function show(Request $request): ProfileResource
    {
        return new ProfileResource($request->user());
    }

    public function update(ProfileUpdateRequest $request): ProfileResource
    {
        return new ProfileResource($this->profiles->update($request->user(), $request->validated()));
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->profiles->changePassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return response()->json(['message' => 'Password changed successfully.']);
    }

    public function changeLanguage(ChangeLanguageRequest $request): ProfileResource
    {
        return new ProfileResource($this->profiles->changeLanguage($request->user(), $request->validated('preferred_language')));
    }

    public function uploadAvatar(AvatarUploadRequest $request): ProfileResource
    {
        return new ProfileResource($this->profiles->uploadAvatar($request->user(), $request->file('avatar')));
    }
}
