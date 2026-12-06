<?php

namespace App\Services\Categories;

use App\Exceptions\BusinessException;
use App\Models\Category;
use App\QueryFilters\CategoryFilter;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function paginate(CategoryFilter $filters)
    {
        return $filters->apply()
            ->paginate(10)
            ->withQueryString();
    }

    public function getCategoryById(int $id): Category
    {
        return Category::query()->findOrFail($id);
    }

    public function createCategory(array $data): Category
    {
        return Category::create($data);
    }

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
