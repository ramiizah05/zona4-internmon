<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramStudi extends Dasar
{
    protected $table = 'program_studi';

    public function universitas(): BelongsTo
    {
        return $this->belongsTo(Universitas::class);
    }
}
