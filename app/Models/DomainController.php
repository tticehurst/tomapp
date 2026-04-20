<?php

namespace App\Models;

use Database\Factories\DomainControllerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['domain_name', 'ip_address', 'username', 'password', 'port', 'use_tls', 'use_ssl', 'skip_certificate_verification', 'updated_by'])]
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
}
