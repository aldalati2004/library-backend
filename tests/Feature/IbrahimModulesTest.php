<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class IbrahimModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_routes_require_an_active_account_with_permission(): void
    {
        $book = $this->book();
        $member = $this->libraryUser();
        $favorite = $member->favorites()->create(['book_id' => $book->id]);
        $routes = [
            ['GET', 'profile'], ['PUT', 'profile'], ['POST', 'profile/password'],
            ['POST', 'profile/avatar'], ['POST', 'profile/language'],
            ['GET', 'books'], ['GET', "books/$book->id"],
            ['GET', 'authors'], ['GET', "authors/$book->author_id"], ['GET', "authors/$book->author_id/books"],
            ['GET', 'categories'], ['GET', "categories/$book->category_id"], ['GET', "categories/$book->category_id/books"],
            ['GET', 'favorites'], ['POST', 'favorites'], ['DELETE', "favorites/$favorite->id"],
        ];
        $inactive = $this->libraryUser();
        $inactive->forceFill(['status' => 'inactive'])->save();
        $withoutRole = $this->libraryUser();
        $withoutRole->removeRole('member');

        foreach ($routes as [$method, $path]) {
            $this->json($method, "/api/$path")->assertUnauthorized();
        }
        foreach ([$inactive, $withoutRole] as $user) {
            $token = $user->createToken('test')->plainTextToken;
            foreach ($routes as [$method, $path]) {
                $this->asToken($token)->json($method, "/api/$path")->assertStatus($user === $inactive ? 401 : 403);
            }
        }
        $this->assertDatabaseHas('favorites', ['id' => $favorite->id, 'user_id' => $member->id]);
    }

    public function test_librarian_can_access_own_profile_and_catalogue_but_not_favorites(): void
    {
        $book = $this->book();
        $librarian = $this->libraryUser('librarian');
        $favorite = $this->libraryUser()->favorites()->create(['book_id' => $book->id]);
        $this->asUser($librarian)->getJson('/api/profile')->assertOk()->assertJsonPath('data.id', $librarian->id);
        $this->putJson('/api/profile', ['last_name' => 'Staff'])->assertOk()->assertJsonPath('data.last_name', 'Staff');
        $this->postJson('/api/profile/language', ['preferred_language' => 'en'])->assertOk()->assertJsonPath('data.preferred_language', 'en');
        $this->postJson('/api/profile/avatar')->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->postJson('/api/profile/password')->assertUnprocessable()->assertJsonValidationErrors('current_password');
        foreach (['books', 'authors', 'categories'] as $path) {
            $this->getJson("/api/$path")->assertOk()->assertJsonPath('meta.total', 1);
        }
        $this->getJson('/api/favorites')->assertForbidden();
        $this->postJson('/api/favorites', ['book_id' => $book->id])->assertForbidden();
        $this->deleteJson("/api/favorites/$favorite->id")->assertForbidden();
        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', ['id' => $favorite->id]);
    }

    public function test_profile_contains_only_the_authenticated_readers_public_fields(): void
    {
        $this->libraryUser();
        $me = $this->libraryUser();
        $me->forceFill(['remember_token' => 'remember-me', 'first_name' => 'ليلى'])->save();
        $this->asUser($me)->getJson('/api/profile')->assertOk()->assertExactJson([
            'data' => [
                'id' => $me->id, 'first_name' => 'ليلى', 'last_name' => 'Reader', 'full_name' => 'ليلى Reader',
                'phone' => $me->phone, 'email' => $me->email, 'avatar' => null, 'avatar_url' => null,
                'preferred_language' => 'ar', 'status' => 'active', 'last_login_at' => null,
                'created_at' => $me->created_at->toJSON(),
            ],
        ]);
    }

    public function test_partial_updates_only_change_the_readers_editable_fields(): void
    {
        $me = $this->libraryUser();
        $other = $this->libraryUser();
        $me->forceFill(['email_verified_at' => now()])->save();
        $original = $me->refresh()->getAttributes();
        $untouched = $other->getAttributes();
        $this->asUser($me);
        foreach ([
            ['first_name' => 'Lina'],
            ['last_name' => 'Ali'],
            ['first_name' => 'Nour', 'last_name' => 'Saleh'],
        ] as $names) {
            $original = $names + $original;
            $this->putJson('/api/profile', $names + [
                'id' => $other->id, 'user_id' => $other->id, 'role' => 'admin', 'roles' => ['admin'],
                'permissions' => ['users.delete'], 'password' => 'Ignore123!', 'status' => 'inactive',
                'phone' => '0999999999', 'avatar' => 'other.png', 'preferred_language' => 'en',
            ])->assertOk()->assertJsonPath('data.id', $me->id)
                ->assertJsonPath('data.full_name', $original['first_name'].' '.$original['last_name']);
            $this->assertDatabaseHas('users', array_diff_key($original, ['updated_at' => true]));
            $this->assertSame(['member'], $me->refresh()->getRoleNames()->all());
            $this->assertFalse($me->can('users.delete'));
            $this->assertSame($untouched, $other->refresh()->getAttributes());
        }

        $this->putJson('/api/profile', ['email' => strtoupper($me->email)])->assertOk();
        $this->assertNotNull($me->refresh()->email_verified_at);
        $this->putJson('/api/profile', ['email' => ' New@Example.org ', 'email_verified_at' => now()->toISOString()])
            ->assertOk()->assertJsonPath('data.email', 'new@example.org');
        $this->assertDatabaseHas('users', ['id' => $me->id, 'email' => 'new@example.org', 'email_verified_at' => null]);
        $this->assertSame($untouched, $other->refresh()->getAttributes());
    }

    public function test_bad_names_and_emails_are_rejected_without_partial_writes(): void
    {
        $me = $this->libraryUser();
        $taken = $this->libraryUser()->email;
        $limit = str_repeat('م', 100);
        $email = 'a@'.str_repeat('x.', 124).'test';
        $this->asUser($me)->putJson('/api/profile', ['first_name' => $limit, 'last_name' => $limit, 'email' => $email])
            ->assertOk()->assertJsonPath('data.email', $email);
        $this->assertDatabaseHas('users', ['id' => $me->id, 'first_name' => $limit, 'last_name' => $limit, 'email' => $email]);
        $before = $me->refresh()->getAttributes();
        foreach ([
            'first_name' => ['', ['bad'], $limit.'م'],
            'last_name' => [null, 42, $limit.'م'],
            'email' => ['invalid', strtoupper($taken), 'a'.$email],
        ] as $field => $values) {
            foreach ($values as $value) {
                $this->putJson('/api/profile', [$field => $value] + ['first_name' => 'Lina', 'last_name' => 'Ali'])
                    ->assertUnprocessable()->assertJsonValidationErrors($field);
                $this->assertSame($before, $me->refresh()->getAttributes());
            }
        }
    }

    public static function invalidPasswordChanges(): array
    {
        $current = ['current_password' => 'Example123!'];
        $new = ['password' => 'Updated123!', 'password_confirmation' => 'Updated123!'];

        return [
            'missing current password' => [$new, 'current_password'],
            'incorrect current password' => [['current_password' => 'incorrect'] + $new, 'current_password'],
            'missing password' => [$current + ['password_confirmation' => 'Updated123!'], 'password'],
            'too short' => [$current + ['password' => 'Short1!', 'password_confirmation' => 'Short1!'], 'password'],
            'missing confirmation' => [$current + ['password' => 'Updated123!'], 'password'],
            'confirmation mismatch' => [$current + ['password_confirmation' => 'Mismatch123!'] + $new, 'password'],
        ];
    }

    #[DataProvider('invalidPasswordChanges')]
    public function test_failed_password_change_preserves_password_and_sessions(array $payload, string $field): void
    {
        $user = $this->libraryUser();
        $password = $user->password;
        $phone = $user->createToken('phone')->plainTextToken;
        $web = $user->createToken('web')->plainTextToken;

        $this->asToken($phone)->postJson('/api/profile/password', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($password, $user->refresh()->password);
        $this->assertSame(2, $user->tokens()->count());
        foreach ([$phone, $web] as $token) {
            $this->asToken($token)->getJson('/api/profile')->assertOk()->assertJsonPath('data.id', $user->id);
        }
    }

    public function test_password_change_switches_login_credentials_only_for_the_current_user(): void
    {
        $user = $this->libraryUser();
        $user->forceFill(['remember_token' => 'remember-me'])->save();
        $other = $this->libraryUser();
        $otherToken = $other->createToken('other')->plainTextToken;
        $old = ['phone' => $user->phone, 'password' => 'Example123!'];
        $token = $this->postJson('/api/login', $old)->assertOk()->json('access_token');
        $this->asToken($token)->postJson('/api/profile/password', [
            'current_password' => $old['password'], 'password' => 'Another123!',
            'password_confirmation' => 'Another123!', 'user_id' => $other->id,
        ])->assertOk()->assertJsonPath('message', 'Password changed successfully.');

        $this->assertTrue(Hash::check('Another123!', $user->refresh()->password));
        $this->assertNull($user->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->asToken($token)->getJson('/api/profile')->assertUnauthorized();
        $this->postJson('/api/login', $old)->assertUnauthorized();
        $newToken = $this->postJson('/api/login', ['phone' => $user->phone, 'password' => 'Another123!'])
            ->assertOk()->json('access_token');
        $this->asToken($newToken)->getJson('/api/profile')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->assertTrue(Hash::check('Example123!', $other->refresh()->password));
        $this->asToken($otherToken)->getJson('/api/profile')->assertOk()->assertJsonPath('data.id', $other->id);
    }

    public function test_language_selection_is_persistent_and_limited_to_arabic_and_english(): void
    {
        $me = $this->libraryUser();
        $before = $me->getAttributes();
        unset($before['updated_at'], $before['preferred_language']);
        $this->asUser($me);
        foreach (['en', 'ar'] as $language) {
            $this->postJson('/api/profile/language', ['preferred_language' => $language, 'first_name' => 'Ignored'])
                ->assertOk()->assertJsonPath('data.preferred_language', $language);
            $this->assertDatabaseHas('users', $before + ['preferred_language' => $language]);
            $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.preferred_language', $language);
        }
        foreach ([[], ['preferred_language' => 'fr'], ['preferred_language' => ['ar']]] as $invalid) {
            $this->postJson('/api/profile/language', $invalid)->assertUnprocessable()->assertJsonValidationErrors('preferred_language');
            $this->assertDatabaseHas('users', $before + ['preferred_language' => 'ar']);
        }
    }

    public function test_avatar_validation_and_replacement_preserve_other_users_files(): void
    {
        $disk = Storage::fake('public');
        $other = $this->libraryUser();
        $otherPath = $this->asUser($other)->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('other.png')])
            ->assertOk()->json('data.avatar');
        $me = $this->libraryUser();
        $upload = $this->asUser($me)->postJson('/api/profile/avatar', [
            'avatar' => UploadedFile::fake()->image('photo.jpg')->size(2048), 'user_id' => $other->id,
        ])->assertOk()->assertJsonPath('data.id', $me->id);
        $path = $upload->json('data.avatar');
        $this->assertMatchesRegularExpression('~^avatars/[^/]+\.jpg$~', $path);
        $upload->assertJsonPath('data.avatar_url', $disk->url($path));
        $disk->assertExists($path);
        $this->assertSame($path, $me->refresh()->avatar);

        foreach ([[], ['avatar' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf')],
            ['avatar' => UploadedFile::fake()->image('big.png')->size(2049)]] as $invalid) {
            $this->postJson('/api/profile/avatar', $invalid)->assertUnprocessable()->assertJsonValidationErrors('avatar');
            $this->assertSame($path, $me->refresh()->avatar);
            $disk->assertExists([$path, $otherPath]);
        }

        $new = $this->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.png')])
            ->assertOk()->json('data.avatar');
        $this->assertNotSame($path, $new);
        $this->assertSame($new, $me->refresh()->avatar);
        $this->assertSame($otherPath, $other->refresh()->avatar);
        $disk->assertMissing($path)->assertExists([$new, $otherPath]);
        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.avatar', $new)
            ->assertJsonPath('data.avatar_url', $disk->url($new));
    }

    public function test_avatar_replacement_does_not_delete_files_outside_the_avatar_directory(): void
    {
        $disk = Storage::fake('public');
        $disk->put('books/cover.jpg', 'cover');
        $user = $this->libraryUser();
        $user->update(['avatar' => 'books/cover.jpg']);

        $this->asUser($user)->postJson('/api/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.jpg')])->assertOk();
        $disk->assertExists('books/cover.jpg');
        $this->assertStringStartsWith('avatars/', $user->refresh()->avatar);
    }

    private function illustratedBook(): Book
    {
        $book = $this->book(3, '21.40');
        $book->update([
            'title' => 'أولاد حارتنا', 'description' => 'رواية',
            'author_id' => Author::create(['name' => 'نجيب محفوظ', 'bio' => 'كاتب'])->id,
            'category_id' => Category::create(['name' => 'روايات', 'description' => 'أدب'])->id,
        ]);
        $book->images()->create(['image_path' => 'books/back.png', 'is_primary' => false, 'sort_order' => 5]);
        $book->images()->create(['image_path' => 'books/front.jpg', 'is_primary' => true, 'sort_order' => 1]);

        return $book;
    }

    private function assertIllustratedBook(Book $book, array $data): void
    {
        $this->assertSame($book->id, $data['id']);
        $this->assertSame('أولاد حارتنا', $data['title']);
        $this->assertSame('رواية', $data['description']);
        $this->assertSame('21.40', $data['price']);
        $this->assertSame(3, $data['stock_quantity']);
        $this->assertSame($book->author_id, $data['author']['id']);
        $this->assertSame('نجيب محفوظ', $data['author']['name']);
        $this->assertSame($book->category_id, $data['category']['id']);
        $this->assertSame('روايات', $data['category']['name']);
        $this->assertCount(2, $data['images']);
        foreach (['books/front.jpg', 'books/back.png'] as $index => $path) {
            $image = $data['images'][$index];
            $this->assertSame($book->images->firstWhere('image_path', $path)->id, $image['id']);
            $this->assertSame($path, $image['image_path']);
            $this->assertSame(Storage::disk('public')->url($path), $image['image_url']);
            $this->assertSame($index === 0, $image['is_primary']);
        }
    }

    public function test_book_list_and_details_show_the_same_relationships_and_ordered_images(): void
    {
        Storage::fake('public');
        $this->asUser($this->libraryUser())->getJson('/api/books')->assertOk()
            ->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
        $plain = $this->book();
        $book = $this->illustratedBook();
        $list = $this->getJson('/api/books')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.*.id', [$book->id, $plain->id])->assertJsonPath('data.1.images', []);
        $this->assertIllustratedBook($book, $list->json('data.0'));
        $this->assertIllustratedBook($book, $this->getJson("/api/books/$book->id")->assertOk()->json('data'));
        $this->getJson("/api/books/$plain->id")->assertOk()->assertJsonPath('data.images', []);
    }

    public function test_book_lists_only_paginate_available_books_while_details_and_inventory_include_zero_stock(): void
    {
        $ids = [];
        for ($i = 0; $i < 11; $i++) {
            $ids[] = $this->book()->id;
        }
        $empty = $this->book(0);
        $deleted = $this->book();
        $deleted->delete();

        $first = $this->asUser($this->libraryUser())->getJson('/api/books?sort=id')->assertOk()
            ->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.total', 11)->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.*.id', array_slice($ids, 0, 10));
        $this->getJson($first->json('links.next'))->assertOk()->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 11)->assertJsonPath('data.*.id', [$ids[10]])->assertJsonPath('links.next', null);
        $this->getJson("/api/books/$empty->id")->assertOk()
            ->assertJsonPath('data.id', $empty->id)->assertJsonPath('data.stock_quantity', 0);
        foreach ([$deleted->id, 999999, 'invalid', '-1'] as $id) {
            $this->getJson("/api/books/$id")->assertNotFound();
        }
        $this->asUser($this->libraryUser('admin'))->getJson('/api/admin/books?filter[stock_quantity]=0')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $empty->id)
            ->assertJsonPath('data.0.stock_quantity', 0);
    }

    public function test_book_sorts_and_filters_include_arabic_titles_and_related_names(): void
    {
        Storage::fake('public');
        $book = $this->illustratedBook();
        $other = $this->book(8, '15.50');
        $other->forceFill(['created_at' => now()->subDay()])->save();
        $this->asUser($this->libraryUser());

        foreach (['id' => $book, 'title' => $other, 'price' => $other, 'stock_quantity' => $book, 'created_at' => $other] as $sort => $first) {
            $ids = $first === $book ? [$book->id, $other->id] : [$other->id, $book->id];
            $this->getJson("/api/books?sort=$sort")->assertOk()->assertJsonPath('data.*.id', $ids);
            $this->getJson("/api/books?sort=-$sort")->assertOk()->assertJsonPath('data.*.id', array_reverse($ids));
        }

        foreach ([
            ['title' => 'حارت'], ['author.name' => 'محفوظ'], ['category.name' => 'روا'],
            ['author_id' => $book->author_id], ['category_id' => $book->category_id],
            ['price' => '21.40'], ['stock_quantity' => 3],
            ['title' => 'أولاد', 'author.name' => 'نجيب', 'category_id' => $book->category_id],
        ] as $filter) {
            $this->getJson('/api/books?'.http_build_query(['filter' => $filter]))->assertOk()
                ->assertJsonPath('data.*.id', [$book->id])->assertJsonPath('meta.total', 1);
        }
        $this->getJson("/api/books?filter[author_id]=$book->author_id&filter[category_id]=$other->category_id")
            ->assertOk()->assertJsonPath('meta.total', 0);
    }

    #[TestWith(['authors', Author::class, 'نجيب محفوظ', 'محفوظ', 'bio'])]
    #[TestWith(['categories', Category::class, 'روايات عربية', 'عربية', 'description'])]
    public function test_group_lists_details_and_soft_deletes(string $path, string $model, string $name, string $search, string $field): void
    {
        $url = "/api/$path";
        $this->asUser($this->libraryUser())->getJson($url)->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
        $group = $model::create(['name' => $name, $field => 'Details']);
        $group->forceFill(['created_at' => now()->subDay()])->save();
        $ids = [];
        foreach (range(1, 10) as $i) {
            $ids[] = $model::create(['name' => sprintf('Item %02d', $i)])->id;
        }
        $deleted = $model::create(['name' => $name.' 2']);
        $deleted->delete();
        $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 11)->assertJsonPath('data.*.id', array_reverse($ids));
        $this->getJson("$url?sort=name")->assertOk()->assertJsonPath('data.*.id', $ids);
        $this->getJson("$url?sort=name&page=2")->assertOk()->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.current_page', 2)->assertJsonPath('data.*.id', [$group->id]);
        foreach (['id', 'created_at'] as $sort) {
            $this->getJson("$url?sort=$sort")->assertOk()->assertJsonPath('data.0.id', $group->id);
        }
        $this->getJson("$url?filter[name]=".rawurlencode($search))->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $group->id);
        $this->getJson("$url/$group->id")->assertOk()->assertJsonPath('data.id', $group->id)
            ->assertJsonPath('data.name', $name)->assertJsonPath("data.$field", 'Details');
        $this->getJson("$url/$group->id/books")->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.total', 0);
        foreach ([$deleted->id, 999999, 'invalid', '-1'] as $id) {
            $this->getJson("$url/$id")->assertNotFound();
            $this->getJson("$url/$id/books")->assertNotFound();
        }
    }

    #[TestWith(['authors', Author::class, 'author_id'])]
    #[TestWith(['categories', Category::class, 'category_id'])]
    public function test_group_books_preserve_parent_scope_filters_and_availability(string $path, string $model, string $key): void
    {
        $group = $model::create(['name' => 'Selected']);
        $outside = $this->book();
        $outside->update(['title' => 'Special']);
        $ids = [];
        foreach (range(1, 11) as $i) {
            $book = $this->book();
            $book->update([$key => $group->id, 'title' => $i === 1 ? 'Special' : "Book $i"]);
            $ids[] = $book->id;
        }
        $this->book(0)->update([$key => $group->id, 'title' => 'Special']);
        $deleted = $this->book();
        $deleted->update([$key => $group->id, 'title' => 'Special']);
        $deleted->delete();

        $url = "/api/$path/$group->id/books";
        $this->asUser($this->libraryUser())->getJson("$url?sort=id")->assertOk()->assertJsonPath('meta.total', 11)
            ->assertJsonPath('data.*.id', array_slice($ids, 0, 10));
        $this->getJson("$url?sort=id&page=2")->assertOk()->assertJsonPath('meta.total', 11)->assertJsonPath('data.*.id', [$ids[10]]);
        $this->getJson("$url?filter[title]=Spec&filter[stock_quantity]=10")->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.*.id', [$ids[0]]);
        $this->getJson("$url?filter[$key]=".$outside->$key)->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_favorite_filters_return_only_owned_books_with_their_relationships(): void
    {
        Storage::fake('public');
        $member = $this->libraryUser();
        $book = $this->illustratedBook();
        $plain = $this->book();
        $this->libraryUser()->favorites()->create(['book_id' => $book->id]);
        $this->asUser($member)->getJson('/api/favorites')->assertOk()->assertJsonPath('meta.total', 0)->assertJsonPath('data', []);

        $added = $this->postJson('/api/favorites', ['book_id' => $book->id])->assertCreated();
        $this->assertIllustratedBook($book, $added->json('data.book'));
        $this->assertDatabaseHas('favorites', ['id' => $added->json('data.id'), 'user_id' => $member->id, 'book_id' => $book->id]);
        $member->favorites()->create(['book_id' => $plain->id]);
        $this->getJson('/api/favorites')->assertOk()->assertJsonPath('meta.total', 2);
        foreach ([['book_id' => $book->id], ['book.title' => 'حارت']] as $filter) {
            $result = $this->getJson('/api/favorites?'.http_build_query(['filter' => $filter]))->assertOk()
                ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $added->json('data.id'))
                ->assertJsonPath('data.0.book_id', $book->id);
            $this->assertIllustratedBook($book, $result->json('data.0.book'));
        }
        $this->getJson('/api/favorites?filter[book.title]=Libr')->assertOk()
            ->assertJsonPath('data.*.book_id', [$plain->id])->assertJsonPath('data.0.book.images', []);
        $this->assertDatabaseCount('favorites', 3);
    }

    public function test_deleted_books_do_not_take_page_slots_or_inflate_favorite_totals(): void
    {
        $member = $this->libraryUser();
        $ids = [];
        foreach (range(1, 11) as $days) {
            $favorite = $member->favorites()->create(['book_id' => $this->book()->id]);
            $favorite->forceFill(['created_at' => now()->subDays($days)])->save();
            $ids[] = $favorite->id;
        }
        $deleted = $this->book();
        $member->favorites()->create(['book_id' => $deleted->id]);
        $deleted->delete();
        $this->libraryUser()->favorites()->create(['book_id' => $this->book()->id]);

        $page = $this->asUser($member)->getJson('/api/favorites')->assertOk()->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.*.id', array_slice($ids, 0, 10));
        $this->getJson($page->json('links.next'))->assertOk()->assertJsonPath('meta.total', 11)
            ->assertJsonPath('data.*.id', [$ids[10]])->assertJsonPath('links.next', null);
        $this->getJson('/api/favorites?sort=created_at')->assertOk()
            ->assertJsonPath('data.*.id', array_slice(array_reverse($ids), 0, 10));
        $this->assertDatabaseCount('favorites', 13);
    }

    public function test_invalid_book_ids_never_create_favorites(): void
    {
        $deleted = $this->book();
        $deleted->delete();
        $this->asUser($this->libraryUser());
        foreach ([[], ['book_id' => 'abc'], ['book_id' => 999999], ['book_id' => $deleted->id]] as $payload) {
            $this->postJson('/api/favorites', $payload)->assertUnprocessable()->assertJsonValidationErrors('book_id');
            $this->assertDatabaseCount('favorites', 0);
        }
    }

    public function test_two_members_can_favorite_the_same_book_and_remove_only_their_own_record(): void
    {
        $me = $this->libraryUser();
        $other = $this->libraryUser();
        $book = $this->book();
        $payload = ['book_id' => $book->id, 'user_id' => $other->id];
        $id = $this->asUser($me)->postJson('/api/favorites', $payload)
            ->assertCreated()->assertJsonPath('data.book_id', $book->id)->json('data.id');
        $mine = ['id' => $id, 'user_id' => $me->id, 'book_id' => $book->id];
        $this->assertDatabaseHas('favorites', $mine);
        $this->postJson('/api/favorites', $payload)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', $mine);

        $otherId = $this->asUser($other)->postJson('/api/favorites', $payload)->assertCreated()->json('data.id');
        $theirs = ['id' => $otherId, 'user_id' => $other->id, 'book_id' => $book->id];
        $this->assertNotSame($id, $otherId);
        $this->assertDatabaseCount('favorites', 2);
        $this->assertDatabaseHas('favorites', $theirs);
        $this->getJson('/api/favorites')->assertOk()->assertJsonPath('data.*.id', [$otherId]);
        foreach ([$id, 999999] as $missing) {
            $this->deleteJson("/api/favorites/$missing")->assertNotFound();
            $this->assertDatabaseHas('favorites', $mine);
            $this->assertDatabaseHas('favorites', $theirs);
        }

        $this->asUser($me)->deleteJson("/api/favorites/$id")->assertOk()->assertJsonPath('message', 'Removed from favorites');
        $this->assertDatabaseMissing('favorites', ['id' => $id]);
        $this->assertDatabaseHas('favorites', $theirs);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'deleted_at' => null]);
        $this->deleteJson("/api/favorites/$id")->assertNotFound();
        $this->assertDatabaseCount('favorites', 1);
        $this->assertDatabaseHas('favorites', $theirs);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'deleted_at' => null]);
    }

    public function test_favorite_is_hidden_until_its_soft_deleted_book_is_restored(): void
    {
        $member = $this->libraryUser();
        $book = $this->book();
        $id = $this->asUser($member)->postJson('/api/favorites', ['book_id' => $book->id])
            ->assertCreated()->assertJsonPath('data.book.id', $book->id)->json('data.id');

        $book->delete();
        $this->assertSoftDeleted($book);
        $list = $this->getJson('/api/favorites')->assertOk();
        $this->assertSame(['data' => [], 'total' => 0], [
            'data' => $list->json('data'), 'total' => $list->json('meta.total'),
        ]);
        $this->getJson("/api/favorites?filter[book_id]=$book->id")->assertOk()->assertJsonPath('meta.total', 0);
        $this->assertDatabaseHas('favorites', ['id' => $id, 'user_id' => $member->id, 'book_id' => $book->id]);

        $book->restore();
        $this->getJson('/api/favorites?filter[book.title]=Library')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.book.id', $book->id);
        $this->asUser($this->libraryUser())->getJson('/api/favorites')->assertOk()->assertJsonPath('meta.total', 0);
    }
}
