<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    protected $model = Post::class;

    public function definition(): array
    {
        $title = $this->faker->unique()->sentence(6);

        return [
            'title' => $title,
            'body' => $this->faker->paragraphs(3, true),
            'author_id' => User::factory(),
            'published_at' => null,
            'status' => PostStatus::DRAFT->value,
        ];
    }

    public function published(): self
    {
        return $this->state(function () {
            return [
                'status' => PostStatus::PUBLISHED->value,
                'published_at' => now(),
            ];
        });
    }
}

