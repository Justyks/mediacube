<?php

use App\Enums\RoleEnum;
use App\Events\UserRegistered;
use App\Mail\VerifyEmailMail;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use function Pest\Laravel\artisan;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    artisan('db:seed', ['--class' => RoleSeeder::class]);
});

test('registration', function (): void {
    Mail::fake();

    $response = postJson('/api/v1/auth/register', [
        'name' => 'Иван',
        'email' => 'ivan@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('success', 1)
        ->assertJsonPath('data.user.email', 'ivan@example.com');

    $user = User::query()->where('email', 'ivan@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->hasRole(RoleEnum::VIEWER->value))->toBeTrue();

    Mail::assertSent(VerifyEmailMail::class, function (VerifyEmailMail $mail) use ($user) {
        return $mail->hasTo($user->email);
    });
});

test('verify email', function (): void {
    $user = User::factory()->unverified()->create([
        'email' => 'verify@example.com',
        'password' => 'password123',
    ]);
    $user->assignRole(RoleEnum::VIEWER->value);

    $url = URL::temporarySignedRoute(
        'auth.verify',
        now()->addMinutes((int) config('auth.verification.expire', 60)),
        [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]
    );

    $response = getJson($url);

    $response->assertOk()
        ->assertJsonPath('data.token_type', 'bearer')
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonStructure([
            'data' => [
                'token',
                'token_type',
                'expires_in',
                'user' => [
                    'id',
                    'email',
                    'roles',
                ],
            ],
        ]);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('resend email verification', function (): void {
    Event::fake([UserRegistered::class]);

    $user = User::factory()->unverified()->create([
        'email' => 'resend@example.com',
        'password' => 'password123',
    ]);
    $user->assignRole(RoleEnum::VIEWER->value);

    $response = postJson('/api/v1/auth/email/resend', [
        'email' => $user->email,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.message', 'Письмо с подтверждением отправлено повторно.')
        ->assertJsonPath('success', 1);

    Event::assertDispatched(UserRegistered::class, function (UserRegistered $event) use ($user) {
        return $event->user->is($user);
    });
});

test('login', function (): void {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'password123',
        'email_verified_at' => now(),
    ]);
    $user->assignRole(RoleEnum::VIEWER->value);

    $response = postJson('/api/v1/auth/login', [
        'email' => 'login@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonPath('success', 1)
        ->assertJsonStructure([
            'data' => [
                'token',
                'token_type',
                'expires_in',
                'user' => [
                    'id',
                    'email',
                    'roles',
                ],
            ],
        ]);
});

