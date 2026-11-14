<?php

namespace App\Services;

use LdapRecord\Connection;

class LdapConnectionService
{
    /** @param array{ip_address: string, port: int, domain_name: string, username: string, password: string, use_starttls: bool, use_tls: bool, skip_certificate_verification: bool} $configuration */
    public function fromConfiguration(array $configuration): Connection
    {
        return NewLdapConnection::fromConfiguration($configuration);
    }

    public function detectDirectoryType(Connection $connection): string
    {
        return NewLdapConnection::detectDirectoryType($connection);
    }

    /** @return array{identifiers: list<string>, emails: list<string>} */
    public function getUserIdentifiers(Connection $connection, string $directoryType): array
    {
        return NewLdapConnection::getUserIdentifiers($connection, $directoryType);
    }
}
