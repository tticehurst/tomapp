<?php

namespace App\Services;

use App\Models\DomainController;
use LdapRecord\Connection;
use LdapRecord\Models\Attributes\Guid;

class NewLdapConnection
{
    public static function connect(): Connection
    {
        $dc = DomainController::first();
        if (!$dc) {
            throw new \Exception("No Domain Controller found in the database.");
        }

        return static::fromConfiguration([
            "ip_address" => $dc->ip_address,
            "port" => $dc->port,
            "domain_name" => $dc->domain_name,
            "username" => $dc->username,
            "password" => $dc->password,
            "use_starttls" => $dc->use_starttls,
            "use_tls" => $dc->use_tls,
            "skip_certificate_verification" => $dc->skip_certificate_verification
        ]);
    }

    /** @param array{ip_address: string, port: int, domain_name: string, username: string, password: string, use_starttls: bool, use_tls: bool, skip_certificate_verification: bool} $configuration */
    public static function fromConfiguration(array $configuration): Connection
    {
        return new Connection([
            "hosts" => [$configuration["ip_address"]],
            "port" => $configuration["port"],
            "base_dn" => $configuration["domain_name"],
            "username" => $configuration["username"],
            "password" => $configuration["password"],
            "use_starttls" => $configuration["use_starttls"],
            "use_tls" => $configuration["use_tls"],
            "options" => $configuration["skip_certificate_verification"]
                ? [
                    LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER
                ]
                : []
        ]);
    }

    public static function detectDirectoryType(Connection $connection): string
    {
        $rootDse = $connection->query()->setDn("")->read()->whereHas("objectclass")->first();

        // Forest functionality is an AD-specific Root DSE attribute; absent it, use the OpenLDAP schema.
        return $rootDse && !empty($rootDse["forestfunctionality"]) ? "activedirectory" : "openldap";
    }

    /**
     * @return array{identifiers: list<string>, emails: list<string>}
     */
    public static function getUserIdentifiers(Connection $connection, string $directoryType): array
    {
        $query = $connection
            ->query()
            ->where("objectClass", $directoryType === "activedirectory" ? "user" : "inetOrgPerson")
            ->recursive();

        if ($directoryType === "activedirectory") {
            $query->where("objectCategory", "person");
        }

        $identifiers = [];
        $emails = [];

        foreach ($query->get(["objectguid", "entryuuid", "mail"]) as $entry) {
            $identifier =
                $directoryType === "activedirectory"
                    ? new Guid((string) ($entry["objectguid"][0] ?? ""))->getValue()
                    : $entry["entryuuid"][0] ?? null;

            if (\is_string($identifier) && $identifier !== "") {
                $identifiers[] = $identifier;
            }

            $email = $entry["mail"][0] ?? null;
            if (\is_string($email) && $email !== "") {
                $emails[] = $email;
            }
        }

        return [
            "identifiers" => array_values(array_unique($identifiers)),
            "emails" => array_values(array_unique($emails))
        ];
    }
}
