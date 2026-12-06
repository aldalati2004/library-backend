<?php

namespace App\Services\Books;

use App\Exceptions\BusinessException;
use App\Models\Book;
use Nette\Schema\ValidationException;

class BookService
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    public function paginate($filters)
    {
        return $filters->apply()
            ->with(['author', 'category', 'images'])
            ->paginate(10)
            ->withQueryString();
    }

    public function getBookById(int $id): Book
    {
        return Book::with(['author', 'category', 'images'])
            ->findOrFail($id);
    }

    public function createBook(array $data): Book
    {
        $book = Book::create($data);

        return $book->load(['author', 'category', 'images']);
    }

    public function updateBook(int $id, array $data): Book
    {
        $book = $this->getBookById($id);

        $book->update($data);

        return $book->refresh();
    }

    public function deleteBook(int $id): void
    {
        $book = $this->getBookById($id);
        $book->delete();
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
