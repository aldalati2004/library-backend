<?php

namespace App\Services\Favorites;

use App\Models\Favorite;
use App\Models\User;
use App\QueryFilters\FavoriteFilter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FavoriteService
{
    /** @return LengthAwarePaginator<int, Favorite> */
    public function paginate(User $user, FavoriteFilter $filters): LengthAwarePaginator
    {
        return $filters->apply($user)
            ->whereHas('book')
            ->with(['book.author', 'book.category', 'book.images'])
            ->paginate(10)
            ->withQueryString();
    }

    public function add(User $user, int $bookId): Favorite
    {
        $favorite = $user->favorites()->firstOrCreate(['book_id' => $bookId]);

        return $favorite->load(['book.author', 'book.category', 'book.images']);
    }

    public function remove(User $user, int $favoriteId): void
    {
        $user->favorites()->whereKey($favoriteId)->firstOrFail()->delete();
    }
}
