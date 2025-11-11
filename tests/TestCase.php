<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected User $author;

    protected string $token;

    public function setAuthor(User $author): void
    {
        $this->author = $author;
    }

    public function author(): User
    {
        return $this->author;
    }

    public function setToken(string $token): void
    {
        $this->token = $token;
    }

    public function token(): string
    {
        return $this->token;
    }
}
