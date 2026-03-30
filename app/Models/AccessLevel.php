<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Hidden(['user_id'])]
class AccessLevel extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
