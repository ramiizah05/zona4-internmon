<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Ekspor extends Dasar
{
    use HasUuids;

    protected $table = 'ekspor';
}
