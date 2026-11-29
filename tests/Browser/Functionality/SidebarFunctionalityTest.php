<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $user = User::factory()->create()->assignRole('admin');
    actingAs($user);
});

describe('sidebar header button', function () {});
