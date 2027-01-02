<?php

namespace App\Services\Categories;

use App\Exceptions\BusinessException;
use App\Models\Book;
use App\Models\Category;
use App\QueryFilters\BookFilter;
use App\QueryFilters\CategoryFilter;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @phpstan-type CategoryStoreData array{name: string, description?: string|null}
 */
class CategoryService
{
    /**
     * @return LengthAwarePaginator<int, Category>
     */
    public function paginate(CategoryFilter $filters): LengthAwarePaginator
    {
        return $filters->apply()
            ->paginate(10)
            ->withQueryString();
    }

    public function getCategoryById(int $id): Category
    {
        return Category::query()->findOrFail($id);
    }

    /** @return LengthAwarePaginator<int, Book> */
    public function getCategoryBooks(int $id, BookFilter $filters): LengthAwarePaginator
    {
        $category = $this->getCategoryById($id);

        return $filters->apply()
            ->where('category_id', $category->id)
            ->where('stock_quantity', '>', 0)
            ->with(['author', 'category', 'images'])
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * @param  CategoryStoreData  $data
     */
    public function createCategory(array $data): Category
    {
        return Category::create($data);
    }

    /**
     * @param  array{name?: string, description?: string|null}  $data
     */
    public function updateCategory(int $id, array $data): Category
    {
        $category = $this->getCategoryById($id);

        $category->update($data);

        return $category->refresh();
    }

    public function deleteCategory(int $id): void
    {
        $category = $this->getCategoryById($id);

        if ($category->books()->exists()) {
            throw new BusinessException(
                'Cannot delete a category that contains books.'
            );
        }

        $category->delete();
    }

    public function restoreCategory(int $id): void
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        $category->restore();
    }
}
