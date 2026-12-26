<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Semua atribut diisi dari array yang disusun sendiri di server, bukan dari request mentah. */
abstract class Dasar extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
