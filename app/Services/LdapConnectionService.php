<?php

namespace App\Services;

use LdapRecord\Connection;

class LdapConnectionService
{
    public function fromConfiguration(array $configuration): Connection
    {
        return NewLdapConnection::fromConfiguration($configuration);
    }

    public function detectDirectoryType(Connection $connection): string
    {
        return NewLdapConnection::detectDirectoryType($connection);
    }

    public function getUserIdentifiers(Connection $connection, string $directoryType): array
    {
        return NewLdapConnection::getUserIdentifiers($connection, $directoryType);
    }
}
