<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportsControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    private $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reports = [
            'valid all users' => [
                'name' => 'Valid Report for All Users',
                'description' => 'A report that is accessible to all users.',
            ],
            'valid with role lecturer' => [
                'name' => 'Valid Report with Roles',
                'description' => 'A report that is accessible to users with specific roles.',
                'roles' => ['lecturer'],
            ],
            'valid admin only' => [
                'name' => 'Valid Report for Admins',
                'description' => 'A report that is accessible to users with the admin role.',
                'roles' => ['admin'],
            ],
        ];

        Config::set('reports', $this->reports);
    }

    public static function userRoleProvider(): array
    {
        return [
            'admin and lecturer' => [
                ['admin', 'lecturer'],
                null
            ],
            'lecturer only' => [
                ['lecturer'],
                ['valid all users', 'valid with role lecturer']
            ],
            'admin only' => [
                ['admin'],
                ['valid all users', 'valid admin only']
            ],
            'no roles' => [
                ['public reports'],
                ['valid all users']
            ],
        ];
    }

    #[DataProvider('userRoleProvider')]
    public function test_index_returns_reports_allowed_for_user(array $roles, ?array $expectedKeys): void
    {
        $expectedReports = $expectedKeys === null
            ? $this->reports
            : array_intersect_key($this->reports, array_flip($expectedKeys));

        $user = User::factory()->create();

        if ($roles !== []) {
            $user->assignRole($roles);
        }

        $this->actingAs($user);

        $response = $this->get(route('reports.index'));

        $response
            ->assertOk()
            ->assertViewIs('reports.reports')
            ->assertViewHas('reports', function (array $reports) use ($expectedReports): bool {
                $this->assertSame($expectedReports, $reports);

                return true;
            });
    }
}
