<?php

namespace App\Services\Authors;

use App\Exceptions\BusinessException;
use App\Models\Author;
use App\Models\Book;
use App\QueryFilters\AuthorFilter;
use App\QueryFilters\BookFilter;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @phpstan-type AuthorStoreData array{name: string, bio?: string|null}
 */
class AuthorService
{
    /**
     * @return LengthAwarePaginator<int, Author>
     */
    public function paginate(AuthorFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()
            ->paginate(10)
            ->withQueryString();
    }

    public function getAuthorById(int $id): Author
    {
        return Author::query()->findOrFail($id);
    }

    /** @return LengthAwarePaginator<int, Book> */
    public function getAuthorBooks(int $id, BookFilter $filters): LengthAwarePaginator
    {
        $author = $this->getAuthorById($id);

        return $filters->apply()
            ->where('author_id', $author->id)
            ->where('stock_quantity', '>', 0)
            ->with(['author', 'category', 'images'])
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * @param  AuthorStoreData  $data
     */
    public function createAuthor(array $data): Author
    {
        return Author::create($data);
    }

    /**
     * @param  array{name?: string, bio?: string|null}  $data
     */
    public function updateAuthor(int $id, array $data): Author
    {
        $author = $this->getAuthorById($id);

        $author->update($data);

        return $author->refresh();
    }

    public function deleteAuthor(int $id): void
    {
        $author = $this->getAuthorById($id);

        if ($author->books()->exists()) {
            throw new BusinessException(
                'Cannot delete an author that has books.'
            );
        }

        $author->delete();
    }

    public function restoreAuthor(int $id): void
    {
        $author = Author::onlyTrashed()->findOrFail($id);

        $author->restore();
    }
}
