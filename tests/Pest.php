<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Pest\Browser\Playwright\Playwright;
use Tests\TestCase;

// if (($_ENV['HEADED'] ?? false) === '1') {
//     pest()->browser()->headed();
// }

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Tests\TestCase calls withoutVite(); browser tests need the real
        // built assets (run `pnpm build` first).
        $this->withVite();
    })
    ->in('Browser');

Playwright::setTimeout(5000); // ms
