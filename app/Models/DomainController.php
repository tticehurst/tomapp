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

#[Fillable(['domain_name', 'ip_address', 'username', 'password', 'port', 'use_tls', 'use_starttls', 'skip_certificate_verification', 'updated_by', 'directory_type'])]
#[Hidden(['password'])]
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
        ];
    }

    /** @return BelongsTo<User, DomainController> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function dnsDomain(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! $this->domain_name) {
                    return null;
                }

                $components = DistinguishedName::make($this->domain_name)->components();

                return str_replace('DC=', '', implode('.', $components));
            },
        );
    }

    /** @return Collection<int, array{dn: string, objectClass: list<string>, name: string, computer_count: int}> */
    public function getRooms(): Collection
    {
        $baseOu = 'OU='.(Setting::get('rooms_ou') ?? 'rooms').','.$this->domain_name;
        $connection = Container::getConnection($this->domain_name);
        $computers = collect($connection->query()
            ->in($baseOu)
            ->where('objectClass', $this->directory_type === 'activedirectory' ? 'computer' : 'device')
            ->recursive()
            ->get());

        $computerCountByOu = $computers
            ->groupBy(fn ($computer) => strtolower(implode(',', array_slice(explode(',', $computer['dn']), 1))));

        /** @return Collection<int, array{dn: string, name: string, computer_count: int}> */
        return collect($connection->query()
            ->in($baseOu)
            ->where('objectClass', 'organizationalUnit')
            ->recursive()
            ->get())
            ->reject(fn (array $ou): bool => strtolower($ou['dn']) === strtolower($baseOu))
            ->reject(fn (array $ou): bool => ! $computerCountByOu->has(strtolower($ou['dn'])))
            ->map(fn (array $ou): array => [
                'dn' => (string) ($ou['dn'] ?? ''),
                'name' => (string) ($ou['ou'][0] ?? $ou['cn'][0] ?? $ou['name'][0] ?? 'Unknown'),
                'computer_count' => $computerCountByOu->get(strtolower((string) ($ou['dn'] ?? '')), collect())->count(),
                'objectClass' => $ou['objectclass'] ?? $ou['objectClass'] ?? [],

            ])
            ->values();
    }
}
