<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\FavoriteStoreRequest;
use App\Http\Resources\User\FavoriteResource;
use App\QueryFilters\FavoriteFilter;
use App\Services\Favorites\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favorites) {}

    public function index(Request $request, FavoriteFilter $filters): AnonymousResourceCollection
    {
        return FavoriteResource::collection($this->favorites->paginate($request->user(), $filters));
    }

    public function store(FavoriteStoreRequest $request): FavoriteResource
    {
        return new FavoriteResource($this->favorites->add($request->user(), (int) $request->validated('book_id')));
    }

    public function destroy(Request $request, int $favorite): JsonResponse
    {
        $this->favorites->remove($request->user(), $favorite);

        return response()->json(['message' => 'Removed from favorites']);
    }
}
