<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Hidden(['user_id'])]
class AccessLevel extends Model
{
    /**
     * @return BelongsTo<User, AccessLevel>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);

    }
}
