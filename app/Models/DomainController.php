<?php

namespace App\Models;

use Database\Factories\DomainControllerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use LdapRecord\Container;

#[Fillable(['domain_name', 'ip_address', 'username', 'password', 'port', 'use_tls', 'use_ssl', 'skip_certificate_verification', 'updated_by', 'directory_type'])]
#[Hidden(['password'])]
class DomainController extends Model
{
    /** @use HasFactory<DomainControllerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'use_ssl' => 'boolean',
            'use_tls' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, DomainController> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return Collection<int, array{dn: string, name: string}> */
    public function getRooms(): Collection
    {
        $baseOu = 'OU='.(Setting::get('rooms_ou') ?? 'rooms').','.$this->domain_name;
        $connection = Container::getConnection($this->domain_name);

        $computers = collect($connection->query()
            ->in($baseOu)
            ->where('objectClass', $this->directory_type === 'activedirectory' ? 'computer' : 'device')
            ->recursive()
            ->get());

        /** @var Collection<int, array{dn: string, name: string}> $data */
        $data = $computers->map(function ($computer) {
            return $computer['dn'];
        })
            ->unique()
            ->values()
            ->reject(fn ($ouDn) => strtolower($ouDn) === strtolower($baseOu))
            ->map(function ($ouDn) use ($connection) {
                $ou = $connection->query()->find($ouDn);

                return [
                    'dn' => $ouDn,
                    'objectClass' => $ou['objectclass'],
                    'name' => $ou['ou'][0] ?? $ou['cn'][0] ?? $ou['name'][0] ?? 'Unknown',
                ];
            })
            ->values();

        return $data;
    }
}
