<?php

use App\Enums\PostStatus;
use App\Enums\RoleEnum;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;
use function Pest\Laravel\artisan;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */

    Carbon::setTestNow(Carbon::parse('2024-01-01 12:00:00'));
    Cache::flush();

    artisan('db:seed', ['--class' => RoleSeeder::class]);

    $author = User::factory()->create();
    $author->assignRole(RoleEnum::EDITOR->value);
    $this->setAuthor($author);

    $loginResponse = postJson('/api/v1/auth/login', [
        'email' => $this->author()->email,
        'password' => 'password',
    ]);

    $loginResponse->assertOk();

    $token = (string) $loginResponse->json('data.token');
    expect($token)->not->toBeEmpty();

    $this->setToken($token);
});

afterEach(function (): void {
    Carbon::setTestNow();
    Cache::flush();
});

test('status filter', function (): void {
    $published = Post::factory()
        ->published()
        ->create([
            'title' => 'Published',
            'body' => 'Published.',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDay(),
        ]);

    Post::factory()->create([
        'title' => 'Draft',
        'body' => 'Draft.',
        'author_id' => $this->author()->id,
    ]);

    $response = getJson(
        '/api/v1/posts?'.http_build_query(['status' => PostStatus::PUBLISHED->value]),
        ['Authorization' => 'Bearer '.$this->token()]
    );

    $response->assertOk()
        ->assertJsonPath('success', 1)
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $published->id)
        ->assertJsonPath('data.data.0.status', PostStatus::PUBLISHED->value);
});

test('search filter q', function (): void {
    $matchingTitle = Post::factory()
        ->published()
        ->create([
            'title' => 'Laravel',
            'body' => 'Test',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(1),
        ]);

    $matchingBody = Post::factory()
        ->published()
        ->create([
            'title' => 'Redis',
            'body' => 'Laravel',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(2),
        ]);

    Post::factory()
        ->published()
        ->create([
            'title' => 'Symfony',
            'body' => 'Test',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(3),
        ]);

    $response = getJson(
        '/api/v1/posts?'.http_build_query(['q' => 'laravel']),
        ['Authorization' => 'Bearer '.$this->token()]
    );

    $response->assertOk()
        ->assertJsonPath('success', 1)
        ->assertJsonCount(2, 'data.data');

    $ids = collect($response->json('data.data'))->pluck('id')->all();

    expect($ids)->toEqual([$matchingTitle->id, $matchingBody->id]);
});

test('published_from filter', function (): void {
    $newerPost = Post::factory()
        ->published()
        ->create([
            'title' => 'New',
            'body' => 'New',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(2),
        ]);

    Post::factory()
        ->published()
        ->create([
            'title' => 'Old',
            'body' => 'Old',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(5),
        ]);

    $from = Carbon::now()->subDays(3)->toDateString();

    $response = getJson(
        '/api/v1/posts?'.http_build_query(['published_from' => $from]),
        ['Authorization' => 'Bearer '.$this->token()]
    );

    $response->assertOk()
        ->assertJsonPath('success', 1)
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $newerPost->id);
});

test('published_to filter', function (): void {
    $inRangePost = Post::factory()
        ->published()
        ->create([
            'title' => 'In range',
            'body' => 'In range',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDays(4),
        ]);

    Post::factory()
        ->published()
        ->create([
            'title' => 'Out of range',
            'body' => 'Out of range',
            'author_id' => $this->author()->id,
            'published_at' => Carbon::now()->subDay(),
        ]);

    $to = Carbon::now()->subDays(3)->toDateString();

    $response = getJson(
        '/api/v1/posts?'.http_build_query(['published_to' => $to]),
        ['Authorization' => 'Bearer '.$this->token()]
    );

    $response->assertOk()
        ->assertJsonPath('success', 1)
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $inRangePost->id);
});