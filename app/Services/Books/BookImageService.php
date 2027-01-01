<?php

namespace App\Services\Books;

use App\Models\Book;
use App\Models\BookImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * @phpstan-type BookImageStoreData array{image: UploadedFile, is_primary?: bool|0|1|'0'|'1'}
 */
class BookImageService
{
    /**
     * Create a new class instance.
     */
    public function __construct() {}

    /**
     * @param  BookImageStoreData  $data
     */
    public function storeImage(int $bookId, array $data): BookImage
    {
        $path = null;
        try {
            return DB::transaction(function () use ($bookId, $data, &$path) {
                $book = Book::lockForUpdate()->findOrFail($bookId);
                $isPrimary = ! $book->images()->exists() || (bool) ($data['is_primary'] ?? false);
                $sortOrder = $book->images()->max('sort_order');
                $path = $data['image']->store("books/{$book->id}", 'public');

                if ($path === false) {
                    throw new RuntimeException('Unable to store book image.');
                }

                if ($isPrimary) {
                    $book->images()->update(['is_primary' => false]);
                }

                return $book->images()->create(['image_path' => $path, 'is_primary' => $isPrimary, 'sort_order' => $sortOrder === null ? 0 : $sortOrder + 1]);
            });
        } catch (Throwable $e) {
            if (is_string($path)) {
                Storage::disk('public')->delete($path);
            }

            throw $e;
        }
    }

    /**
     * @param  array{is_primary?: bool|0|1|'0'|'1', sort_order?: int|numeric-string}  $data
     */
    public function updateImage(int $bookId, int $imageId, array $data): BookImage
    {
        return DB::transaction(function () use ($bookId, $imageId, $data) {
            $book = Book::lockForUpdate()->findOrFail($bookId);
            $image = $book->images()->findOrFail($imageId);
            if (array_key_exists('is_primary', $data)) {
                if ((bool) $data['is_primary']) {
                    $book->images()->where('id', '!=', $image->id)->update(['is_primary' => false]);
                } elseif ($image->is_primary) {
                    throw ValidationException::withMessages(['is_primary' => ['Select another image as the primary image first.']]);
                }
            }
            $image->update($data);

            return $image->refresh();
        });
    }

    public function deleteImage(int $bookId, int $imageId): void
    {
        $path = DB::transaction(function () use ($bookId, $imageId) {

            $book = Book::lockForUpdate()->findOrFail($bookId);

            $image = $book->images()->findOrFail($imageId);

            $path = $image->image_path;
            $wasPrimary = $image->is_primary;

            $image->delete();

            if ($wasPrimary) {
                $nextImage = $book->images()->first();

                if ($nextImage) {
                    $nextImage->update([
                        'is_primary' => true,
                    ]);
                }
            }

            return $path;
        });

        Storage::disk('public')->delete($path);
    }
}
