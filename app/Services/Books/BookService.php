<?php

namespace App\Services\Books;

use App\Enums\LoanStatus;
use App\Exceptions\BusinessException;
use App\Models\Book;
use App\QueryFilters\BookFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type BookStoreData array{title: string, description?: string|null, author_id: int|numeric-string, category_id: int|numeric-string, price: numeric, stock_quantity: int|numeric-string}
 */
class BookService
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    /**
     * @return LengthAwarePaginator<int, Book>
     */
    public function paginate(BookFilter $filters, bool $availableOnly = false): LengthAwarePaginator
    {
        $query = $filters->apply();
        if ($availableOnly) {
            $query->where('stock_quantity', '>', 0);
        }

        return $query->with(['author', 'category', 'images'])
            ->paginate(10)
            ->withQueryString();
    }

    public function getBookById(int $id): Book
    {
        return Book::with(['author', 'category', 'images'])
            ->findOrFail($id);
    }

    /**
     * @param  BookStoreData  $data
     */
    public function createBook(array $data): Book
    {
        $book = Book::create($data);

        return $book->load(['author', 'category', 'images']);
    }

    /**
     * @param  array{title?: string, description?: string|null, author_id?: int|numeric-string, category_id?: int|numeric-string, price?: numeric, stock_quantity?: int|numeric-string}  $data
     */
    public function updateBook(int $id, array $data): Book
    {
        $book = $this->getBookById($id);

        $book->update($data);

        return $book->refresh();
    }

    public function deleteBook(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $book = Book::lockForUpdate()->findOrFail($id);
            if ($book->loanItems()->whereHas('loan', fn ($query) => $query
                ->where('status', '!=', LoanStatus::Returned->value))->exists()) {
                throw new BusinessException('Cannot delete a book with active loans.');
            }

            $book->delete();
        });
    }

    public function restoreBook(int $id): void
    {
        $book = Book::onlyTrashed()->findOrFail($id);

        if (! $book->author()->exists()) {
            throw new BusinessException(
                'Cannot restore a book with a deleted author.'
            );
        }

        if (! $book->category()->exists()) {
            throw new BusinessException(
                'Cannot restore a book with a deleted category.'
            );
        }

        $book->restore();
    }
}
