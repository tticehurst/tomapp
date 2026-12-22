<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportsControllerTest extends TestCase
{
    /** @var array<string, array{name: string, description: string, roles?: list<string>, formats?: list<string>}> */
    private array $reports;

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
                'formats' => ['pdf', 'csv'],
            ],
            'valid admin only' => [
                'name' => 'Valid Report for Admins',
                'description' => 'A report that is accessible to users with the admin role.',
                'roles' => ['admin'],
            ],
            'not implemented' => [
                'name' => 'Not Implemented',
                'description' => 'A report without a generator.',
            ],
        ];

        Config::set('reports', $this->reports);
    }

    /**
     * @param  list<string>  $roles
     */
    private function createUser(array $roles = []): User
    {
        $user = User::factory()->create();

        $user->givePermissionTo('access reports');

        if ($roles !== []) {
            $user->assignRole($roles);
        }

        return $user;
    }

    /** @return array<string, array{list<string>, null|list<string>}> */
    public static function userRoleProvider(): array
    {
        return [
            'admin and lecturer' => [
                ['admin', 'lecturer'],
                null,
            ],
            'lecturer only' => [
                ['lecturer'],
                [
                    'valid all users',
                    'valid with role lecturer',
                    'not implemented',
                ],
            ],
            'admin only' => [
                ['admin'],
                [
                    'valid all users',
                    'valid with role lecturer',
                    'valid admin only',
                    'not implemented',
                ],
            ],
            'no roles' => [
                [],
                [
                    'valid all users',

                    'not implemented',
                ],
            ],
        ];
    }

    /**
     * @param  list<string>  $roles
     * @param  null|list<string>  $expectedKeys
     */
    #[DataProvider('userRoleProvider')]
    public function test_index_returns_reports_allowed_for_user(
        array $roles,
        ?array $expectedKeys
    ): void {
        $expectedReports = $expectedKeys === null
            ? $this->reports
            : array_intersect_key($this->reports, array_flip($expectedKeys));

        $user = $this->createUser($roles);

        $response = $this->actingAs($user)
            ->get(route('reports.index'));

        $response
            ->assertOk()
            ->assertViewIs('reports.reports')
            ->assertViewHas('reports', function (array $reports) use ($expectedReports): bool {
                $this->assertSame($expectedReports, $reports);

                return true;
            })
            ->assertViewHas('reportsThatCanBeCSV', function (array $csvReports) use ($expectedReports): bool {
                $expectedCsvReports = isset($expectedReports['valid with role lecturer'])
                    ? ['valid with role lecturer' => $expectedReports['valid with role lecturer']]
                    : [];
                $this->assertSame($expectedCsvReports, $csvReports);

                return true;
            });
    }

    public function test_reports_index_redirects_to_login_for_guest(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('login'));
    }

    /** @return array<string, array{string, list<string>, int}> */
    public static function generatePermissionProvider(): array
    {
        return [
            'all users can access unrestricted report' => [
                'valid all users',
                [],
                302,
            ],
            'lecturer can access lecturer report with pdf' => [
                'valid with role lecturer',
                ['lecturer'],
                302,
            ],
            'admin can access admin report' => [
                'valid admin only',
                ['admin'],
                302,
            ],
            'lecturer cannot access admin report' => [
                'valid admin only',
                ['lecturer'],
                403,
            ],
            'admin can access lecturer report' => [
                'valid with role lecturer',
                ['admin'],
                302,
            ],
        ];
    }

    /**
     * @param  list<string>  $roles
     */
    #[DataProvider('generatePermissionProvider')]
    public function test_generate_checks_report_permissions(
        string $report,
        array $roles,
        int $expectedStatus
    ): void {
        $user = $this->createUser($roles);

        $response = $this->actingAs($user)
            ->from(route('reports.index'))
            ->post(route('reports.generate.pdf', ['report' => $report]));

        $response->assertStatus($expectedStatus);
    }

    public function test_generate_returns_404_for_unknown_report(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('reports.generate.pdf', ['report' => 'unknown']))
            ->assertNotFound();
    }

    public function test_generate_redirects_when_report_is_not_implemented(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->from(route('reports.index'))
            ->post(route('reports.generate.pdf', ['report' => 'not implemented']))
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors([
                'report' => 'Report not implemented yet.',
            ]);
    }

    public function test_generate_redirects_guest_to_login(): void
    {
        $this->post(route('reports.generate.pdf', ['report' => 'poo']))
            ->assertRedirect(route('login'));
    }

    public function test_generate_returns_csv_for_implemented_report(): void
    {
        Config::set('reports.demo', [
            'name' => 'Demo report',
            'description' => 'Test CSV report.',
            'formats' => ['csv'],
        ]);

        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->post(route('reports.generate.csv', ['report' => 'demo']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringStartsWith('Permission,Granted', $response->getContent());
    }

    public function test_generate_csv_redirects_for_unknown_table(): void
    {
        Config::set('reports.demo', [
            'name' => 'Demo report',
            'description' => 'Test CSV report.',
            'formats' => ['csv'],
        ]);

        $user = $this->createUser();

        $this->actingAs($user)
            ->from(route('reports.index'))
            ->post(route('reports.generate.csv', ['report' => 'demo']).'?table=Missing')
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors('report');
    }

    public function test_generate_returns_404_for_unsupported_format(): void
    {
        Config::set('reports.demo', [
            'name' => 'Demo report',
            'description' => 'Test CSV-only report.',
            'formats' => ['csv'],
        ]);

        $user = $this->createUser();

        $this->actingAs($user)
            ->post(route('reports.generate.pdf', ['report' => 'demo']))
            ->assertNotFound();
    }
}
