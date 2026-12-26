<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Feedback extends Dasar
{
    protected $table = 'feedback';

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }
}
