<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\Meta;
use Illuminate\Support\Facades\Cache;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use LdapRecord\Query\Builder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SetupControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Clear cache before each test to ensure a clean state
        Cache::flush();
        Meta::set('setup_complete', 0); // Ensure setup is not marked as complete for tests
    }

    public function test_can_get_to_setup_page(): void
    {
        $response = $this->get('/setup');

        $response->assertStatus(200);
        $response->assertViewIs('setup');
    }

    public function test_redirect_to_setup_page_from_index_via_login(): void
    {
        $this->get('/')->assertRedirectToRoute('login');
        $this->get(route('login'))->assertRedirectToRoute('setup');
    }

    public function test_redirect_to_setup_page_from_other_route(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(302);
        $response->assertRedirectToRoute('setup');
    }

    public function test_successful_ldap_connection(): void
    {
        $formData = [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => 0,
            'use_tls' => 1,
            'skip_certificate_verification' => 1,
        ];

        $response = $this->post('/setup/test-ldap', $formData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Connection successful.',
            ]);
    }

    public function test_failed_ldap_connection_when_ip_has_no_dc(): void
    {
        $formData = [
            'ip_address' => '1.1.1.1', // Invalid IP for testing
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => 0,
            'use_tls' => 1,
            'skip_certificate_verification' => 1,
        ];

        $response = $this->post('/setup/test-ldap', $formData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Bind failed: ldap_bind_ext(): Unable to bind to server: Can\'t contact LDAP server (-1).',
            ]);
    }

    public function test_connection_exception_returns_connection_error(): void
    {
        $mockConnection = $this->createStub(Connection::class);
        $mockConnection->method('connect')->willThrowException(new ConnectionException('Connection failed'));

        $this->app->bind(Connection::class, fn () => $mockConnection);

        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Could not connect to the LDAP server. Check the address, port, and TLS settings.',
            ]);
    }

    /** @return array<string, array{string, string}> */
    public static function invalidLdapCredentialsProvider(): array
    {
        return [
            'unknown username' => ['cn=bob,dc=test,dc=local', 'Passw0rd'],
            'wrong password' => ['cn=administrator,dc=test,dc=local', 'WrongPassword'],
        ];
    }

    #[DataProvider('invalidLdapCredentialsProvider')]
    public function test_failed_ldap_connection_invalid_credentials(string $username, string $password): void
    {
        $formData = [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => $username,
            'ldap_password' => $password,
            'use_starttls' => 0,
            'use_tls' => 1,
            'skip_certificate_verification' => 1,
        ];

        $response = $this->post('/setup/test-ldap', $formData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Bind failed: Invalid credentials.',
            ]);
    }

    public function test_ldap_test_detects_openldap(): void
    {
        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'directory_type' => 'openldap',
        ]);
    }

    public function test_ldap_test_rejects_a_base_dn_that_does_not_exist(): void
    {
        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=internal',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Could not read the LDAP directory or detect its type.',
            ]);
    }

    public function test_ldap_test_detects_activedirectory(): void
    {
        $mockQuery = $this->createStub(Builder::class);
        $mockQuery->method('setDn')->willReturnSelf();
        $mockQuery->method('read')->willReturnSelf();
        $mockQuery->method('whereHas')->willReturnSelf();
        $mockQuery->method('first')->willReturn([
            'objectclass' => ['top'],
            'forestfunctionality' => ['7'],
        ]);

        $mockConnection = $this->createStub(Connection::class);
        $mockConnection->method('query')->willReturn($mockQuery);

        $this->app->bind(Connection::class, fn () => $mockConnection);

        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'directory_type' => 'activedirectory',
        ]);
    }

    public function test_ldap_test_returns_an_error_on_rootdse_failure(): void
    {
        $mockQuery = $this->createStub(Builder::class);
        $mockQuery->method('setDn')->willReturnSelf();
        $mockQuery->method('read')->willReturnSelf();
        $mockQuery->method('whereHas')->willReturnSelf();
        $mockQuery->method('first')->willThrowException(new \Exception('RootDSE query failed'));

        $mockConnection = $this->createStub(Connection::class);
        $mockConnection->method('query')->willReturn($mockQuery);

        $this->app->bind(Connection::class, fn () => $mockConnection);

        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Could not verify the LDAP directory.',
        ]);
    }

    public function test_ldap_response_when_can_not_meet_domain_controller(): void
    {
        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.2', // Invalid IP for testing
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Bind failed: ldap_bind_ext(): Unable to bind to server: Can\'t contact LDAP server (-1).',
        ]);
    }

    /** @return array<string, array{string, mixed}> */
    public static function invalidLdapFieldProvider(): array
    {
        return [
            'port missing' => ['port', null],
            'port not an integer' => ['port', 'abc'],
            'port is a float' => ['port', '13.89'],
            'domain_name missing' => ['domain_name', null],
            'username missing' => ['username', null],
            'ldap_password missing' => ['ldap_password', null],
        ];
    }

    #[DataProvider('invalidLdapFieldProvider')]
    public function test_test_ldap_validates_required_connection_fields(string $field, mixed $value): void
    {
        $payload = [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => false,
            'skip_certificate_verification' => true,
        ];

        if ($value === null) {
            unset($payload[$field]);
        } else {
            $payload[$field] = $value;
        }

        $response = $this->postJson('/setup/test-ldap', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([$field]);
        $response->assertJsonMissingPath('success');
    }

    public function test_test_ldap_reports_all_missing_connection_fields_at_once(): void
    {
        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'port',
            'domain_name',
            'username',
            'ldap_password',
        ]);
    }

    public function test_store_correctly_validates_and_creates_database_entries(): void
    {
        $password = fake()->unique()->password(8);
        $email = fake()->unique()->safeEmail();

        $response = $this->post('/setup', [
            'name' => fake()->unique()->name(),
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
            'directory_type' => 'openldap',
        ]);

        $response->assertRedirectToRoute('welcome');
        $response->assertSessionHas('success', 'Setup complete! Welcome to '.config('app.name').'.');
        $this->assertDatabaseHas('users', [
            'email' => $email,
        ]);
        $this->assertDatabaseHas('domain_controllers', [
            'domain_name' => 'dc=test,dc=local',
        ]);
        $this->assertEquals(1, Meta::get('setup_complete'));
        $this->assertEquals('openldap', DomainController::first()->directory_type);
        $this->assertFalse(Cache::has('setup_complete'));
    }

    public function test_error_json_response_if_tls_and_starttls_are_both_enabled_or_false(): void
    {
        $this->withoutExceptionHandling();
        $response = $this->post('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => true,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422);

        $response->assertJson([
            'success' => false,
            'message' => 'Choose either LDAPS or StartTLS.',
        ]);
    }

    public function test_error_json_response_if_directory_type_is_invalid(): void
    {
        $mockConnection = $this->createStub(Connection::class);
        $mockConnection->method('connect')->willThrowException(new LdapRecordException);

        $this->app->bind(Connection::class, fn () => $mockConnection);

        $response = $this->postJson('/setup/test-ldap', [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_starttls' => false,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Could not read the LDAP directory or detect its type.',
            ]);
    }
}
