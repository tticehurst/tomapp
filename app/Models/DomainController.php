<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['domain_name', 'ip_address', 'username', 'password'])]
#[Hidden(['password'])]
class DomainController extends Model
{
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class);
    }
}
