<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Services\NewLdapConnection;
use LdapRecord\Connection;
use LdapRecord\Query\Builder;
use Tests\TestCase;

class NewLdapConnectionTest extends TestCase
{
    public function test_exception_raised_when_no_dc_in_database(): void
    {
        DomainController::query()->delete();
        $this->expectException(\Exception::class);
        $this->expectExceptionMessageIsOrContains("No Domain Controller found in the database.");

        NewLdapConnection::connect();
    }

    public function test_detect_directory_type_identifies_active_directory(): void
    {
        $connection = $this->createMock(Connection::class);
        $query = $this->createMock(Builder::class);

        $connection->expects($this->once())->method("query")->willReturn($query);
        $query->expects($this->once())->method("setDn")->with("")->willReturnSelf();
        $query->expects($this->once())->method("read")->willReturnSelf();
        $query->expects($this->once())->method("whereHas")->with("objectclass")->willReturnSelf();

        $rootDseEntry = [
            "forestfunctionality" => ["7"]
        ];

        $query->expects($this->once())->method("first")->willReturn($rootDseEntry);

        $directoryType = NewLdapConnection::detectDirectoryType($connection);

        $this->assertEquals("activedirectory", $directoryType);
    }

    public function test_get_user_identifiers_for_active_directory(): void
    {
        $connection = $this->createMock(Connection::class);
        $query = $this->createMock(Builder::class);

        $connection->expects($this->once())->method("query")->willReturn($query);
        $query->expects($this->exactly(2))->method("where")->willReturnSelf();
        $query->expects($this->once())->method("recursive")->willReturnSelf();
        $query
            ->expects($this->once())
            ->method("get")
            ->with(["objectguid", "entryuuid", "mail"])
            ->willReturn([
                [
                    "objectguid" => [hex2bin("33221100554477668899aabbccddeeff")],
                    "mail" => ["user@example.test"]
                ],
                [
                    "objectguid" => [hex2bin("33221100554477668899aabbccddeeff")],
                    "mail" => [""]
                ]
            ]);

        $directory = NewLdapConnection::getUserIdentifiers($connection, "activedirectory");

        $this->assertCount(1, $directory["identifiers"]);
        $this->assertCount(1, $directory["emails"]);
    }

    public function test_get_user_identifiers_for_openldap(): void
    {
        $connection = $this->createMock(Connection::class);
        $query = $this->createMock(Builder::class);

        $connection->expects($this->once())->method("query")->willReturn($query);
        $query->expects($this->once())->method("where")->willReturnSelf();
        $query->expects($this->once())->method("recursive")->willReturnSelf();
        $query
            ->expects($this->once())
            ->method("get")
            ->with(["objectguid", "entryuuid", "mail"])
            ->willReturn([
                [
                    "entryuuid" => ["user-id"],
                    "mail" => ["user@example.test"]
                ],
                [
                    "entryuuid" => ["user-id"],
                    "mail" => [""]
                ],
                [
                    "mail" => ["other@example.test"]
                ]
            ]);

        $directory = NewLdapConnection::getUserIdentifiers($connection, "openldap");

        $this->assertSame(["user-id"], $directory["identifiers"]);
        $this->assertSame(["user@example.test", "other@example.test"], $directory["emails"]);
    }
}
