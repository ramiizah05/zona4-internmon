<?php

namespace App\Support;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

/** Kegagalan yang pesannya memang ditujukan ke pengguna. */
class Gagal extends Exception implements ShouldntReport
{
    public function __construct(public int $status, string $pesan, public array $errors = [])
    {
        parent::__construct($pesan);
    }

    public static function tolak(int $status, string $pesan, array $errors = []): never
    {
        throw new self($status, $pesan, $errors);
    }

    public static function salah(array $errors): never
    {
        throw new self(422, 'Periksa kembali isian yang ditandai.', $errors);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'errors' => (object) $this->errors], $this->status);
    }
}
