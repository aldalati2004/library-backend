<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\BookResource;
use App\QueryFilters\BookFilter;
use App\Services\Books\BookService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books) {}

    public function index(BookFilter $filters): AnonymousResourceCollection
    {
        return BookResource::collection($this->books->paginate($filters, availableOnly: true));
    }

    public function show(int $book): BookResource
    {
        return new BookResource($this->books->getBookById($book));
    }
}
