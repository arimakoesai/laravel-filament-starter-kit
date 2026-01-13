<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Auto-generate UUIDs for models in SQLite tests
        if (DB::getDriverName() === 'sqlite') {
            \App\Models\User::creating(fn ($user) => $user->id ??= Str::uuid());
        }
    }
}
