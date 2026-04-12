<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['domain_name', 'ip_address', 'username', 'password', 'port', 'use_tls', 'use_ssl', 'skip_certificate_verification'])]
#[Hidden(['password'])]
class DomainController extends Model
{
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'use_ssl' => 'boolean',
            'use_tls' => 'boolean',
        ];
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class);
    }
}
