<?php

namespace Tests;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || config('database.connections.sqlite.url') || config('cache.default') !== 'array'
            || config('queue.default') !== 'sync' || config('mail.default') !== 'array') {
            throw new \RuntimeException('Tests require in-memory SQLite, array cache and mail, and a sync queue.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    protected function libraryUser(string $role = 'member'): User
    {
        if (! Role::exists()) {
            $this->seed(RolePermissionSeeder::class);
        }

        $number = User::withTrashed()->count() + 1;
        $user = User::create([
            'first_name' => 'Sam', 'last_name' => 'Reader',
            'phone' => sprintf('09%08d', $number), 'email' => "user$number@example.org",
            'password' => 'Example123!',
        ]);
        $user->assignRole($role);

        return $user->refresh();
    }

    protected function asToken(string $token): static
    {
        Auth::forgetGuards();

        return $this->withToken($token);
    }

    protected function asUser(User $user): static
    {
        return $this->asToken($user->createToken('test')->plainTextToken);
    }

    protected function book(int $stock = 10, string $price = '12.50'): Book
    {
        return Book::create([
            'title' => 'Library book', 'author_id' => Author::firstOrCreate(['name' => 'Author'])->id,
            'category_id' => Category::firstOrCreate(['name' => 'Fiction'])->id,
            'stock_quantity' => $stock, 'price' => $price,
        ]);
    }

    protected function item(Book $book, int $quantity = 1): array
    {
        return ['book_id' => $book->id, 'quantity' => $quantity, 'return_date' => today()->addWeek()->toDateString()];
    }

    protected function loanPayload(array ...$items): array
    {
        return ['delivery_address' => 'Library street', 'items' => $items];
    }
}
