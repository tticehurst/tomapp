<?php

namespace App\Models;

use Database\Factories\DomainControllerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use LdapRecord\Container;
use LdapRecord\Models\Attributes\DistinguishedName;
use LdapRecord\Models\Attributes\Guid;

#[Fillable(['domain_name', 'ip_address', 'username', 'password', 'port', 'use_tls', 'use_starttls', 'skip_certificate_verification', 'updated_by', 'directory_type'])]
#[Hidden(['password'])]
/**
 * @property-read string|null $dnsDomain
 */
class DomainController extends Model
{
    /** @use HasFactory<DomainControllerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'use_starttls' => 'boolean',
            'use_tls' => 'boolean',
            'skip_certificate_verification' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, DomainController> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function dnsDomain(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $components = DistinguishedName::make($this->domain_name)->components();

                return str_replace('DC=', '', implode('.', $components));
            },
        );
    }

    private function normaliseGuid(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }

        if (\strlen($raw) === 16) {
            return strtolower((new Guid($raw))->getValue());
        }

        return strtolower($raw);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function getComputersInOU(string $ou, bool $recursive = true): Collection
    {
        $connection = Container::getConnection($this->domain_name);

        $query = $connection->query()
            ->in($ou)
            ->where(
                'objectClass',
                $this->directory_type === 'activedirectory'
                    ? 'computer'
                    : 'device'
            );

        // list() searches one level only: the computers directly in this
        // OU, which is how the room import counts them. Recursive would also
        // count the computers of any rooms nested inside it.
        $computers = collect(($recursive ? $query->recursive() : $query->list())->get());

        return $computers;
    }

    /** @return Collection<int, non-empty-string> */
    public function getComputerNamesInOU(string $ou, bool $recursive = true): Collection
    {
        return $this->getComputersInOU($ou, $recursive)
            ->map(
                fn (array $computer): string => (string) ($computer['cn'][0] ?? '')
            )
            ->filter(fn (string $name): bool => $name !== '')
            ->values();
    }

    /** @return Collection<int, array{dn: string, objectClass: list<string>, guid: string, name: string, description: string, computer_count: int}> */
    public function getRooms(): Collection
    {
        $baseOu = 'OU='.(Setting::get('rooms_ou') ?? 'rooms').','.$this->domain_name;

        $connection = Container::getConnection($this->domain_name);

        $normaliseDn = static fn (string $dn): string => strtolower(
            preg_replace('/\s*,\s*/', ',', trim($dn)) ?? trim($dn)
        );

        $computers = collect(
            $connection->query()
                ->in($baseOu)
                ->where(
                    'objectClass',
                    $this->directory_type === 'activedirectory'
                        ? 'computer'
                        : 'device'
                )
                ->recursive()
                ->get()
        );

        // Group computers by their immediate parent OU.
        $computerCountByOu = $computers->groupBy(
            static function (array $computer) use ($normaliseDn): string {
                $dnParts = explode(',', (string) ($computer['dn'] ?? ''));

                array_shift($dnParts);

                return $normaliseDn(implode(',', $dnParts));
            }
        );

        return collect(
            $connection->query()
                ->in($baseOu)
                ->where('objectClass', 'organizationalUnit')
                ->recursive()
                // entryUUID is an operational attribute: OpenLDAP only returns
                // it when asked for by name, so without it every room has an
                // empty guid and the import skips them all.
                ->get(['*', 'entryuuid'])
        )
            // The base OU is a container, not a room.
            ->reject(
                fn (array $ou): bool => $normaliseDn((string) ($ou['dn'] ?? '')) ===
                    $normaliseDn($baseOu)
            )
            // Only include OUs with computers directly inside them.
            ->filter(
                fn (array $ou): bool => $computerCountByOu->has(
                    $normaliseDn((string) ($ou['dn'] ?? ''))
                )
            )
            ->map(
                fn (array $ou): array => [
                    'dn' => (string) ($ou['dn'] ?? ''),
                    'objectClass' => array_values(
                        array_map(
                            'strval',
                            (array) ($ou['objectclass'] ?? $ou['objectClass'] ?? [])
                        )
                    ),
                    'guid' => $this->normaliseGuid(
                        $ou['objectguid'][0] ?? $ou['entryuuid'][0] ?? null
                    ),
                    'name' => (string) (
                        $ou['ou'][0]
                        ?? $ou['cn'][0]
                        ?? $ou['name'][0]
                        ?? 'Unknown'
                    ),
                    'description' => (string) (
                        $ou['description'][0] ?? ''
                    ),
                    'computer_count' => $computerCountByOu
                        ->get(
                            $normaliseDn((string) ($ou['dn'] ?? '')),
                            collect()
                        )
                        ->count(),
                ]
            )
            ->values();
    }
}
