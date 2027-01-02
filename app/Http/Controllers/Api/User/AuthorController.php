<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\AuthorResource;
use App\Http\Resources\User\BookResource;
use App\QueryFilters\AuthorFilter;
use App\QueryFilters\BookFilter;
use App\Services\Authors\AuthorService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuthorController extends Controller
{
    public function __construct(
        private readonly AuthorService $authors
    ) {}

    public function index(AuthorFilter $filters): AnonymousResourceCollection
    {
        return AuthorResource::collection(
            $this->authors->paginate($filters)
        );
    }

    public function show(int $author): AuthorResource
    {
        return new AuthorResource(
            $this->authors->getAuthorById($author)
        );
    }

    public function books(int $author, BookFilter $filters): AnonymousResourceCollection
    {
        return BookResource::collection(
            $this->authors->getAuthorBooks($author, $filters)
        );
    }
}
