<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Enums\PostStatus;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@gmail.com',
            'password' => 'password',
        ]);
        $admin->assignRole(RoleEnum::ADMIN->value);

        $editor = User::factory()->create([
            'name' => 'Editor User',
            'email' => 'editor@gmail.com',
            'password' => 'password',
        ]);
        $editor->assignRole(RoleEnum::EDITOR->value);

        $viewer = User::factory()->create([
            'name' => 'Viewer User',
            'email' => 'viewer@gmail.com',
            'password' => 'password',
        ]);
        $viewer->assignRole(RoleEnum::VIEWER->value);

        $additionalUsers = User::factory()
            ->count(20)
            ->create();
        $roles = RoleEnum::cases();
        $additionalUsers->each(function (User $user) use ($roles): void {
            $role = $roles[array_rand($roles)];
            $user->assignRole($role->value);
        });

        $users = User::all();
        $userIds = $users->pluck('id');

        $posts = Post::factory()
            ->count(100)
            ->state(function () use ($userIds) {
                $status = fake()->boolean(70) ? PostStatus::PUBLISHED : PostStatus::DRAFT;

                return [
                    'author_id' => $userIds->random(),
                    'status' => $status->value,
                    'published_at' => $status === PostStatus::PUBLISHED
                        ? fake()->dateTimeBetween('-60 days', 'now')
                        : null,
                ];
            })
            ->create();

        $postIds = $posts->pluck('id');

        Comment::factory()
            ->count(200)
            ->state(function () use ($userIds, $postIds) {
                return [
                    'post_id' => $postIds->random(),
                    'author_id' => $userIds->random(),
                ];
            })
            ->create();
    }
}
