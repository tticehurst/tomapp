<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['room_name', 'room_description', 'created_by', 'managed_by'])]
class Room extends Model
{
    protected function casts(): array
    {
        return [
            'room_active' => 'boolean',
        ];
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function managedBy()
    {
        return $this->belongsToMany(User::class, 'room_managers', 'room_id', 'user_id');
    }
}
