<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport implements FromArray, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison, WithStyles
{
    public function __construct(private array $kop, private array $kolom, private array $baris) {}

    public function array(): array
    {
        // Baris pemisah harus punya satu sel; array kosong akan dibuang.
        return [...array_map(fn ($k) => [$k], $this->kop), [''], $this->kolom, ...$this->baris];
    }

    public function columnWidths(): array
    {
        $lebar = [];
        foreach ($this->kolom as $i => $judul) {
            $lebar[Coordinate::stringFromColumnIndex($i + 1)] = $i === 0 ? 24 : max(14, mb_strlen($judul) + 2);
        }

        return $lebar;
    }

    public function styles(Worksheet $sheet): array
    {
        $tebal = ['font' => ['bold' => true]];

        return [1 => $tebal, 2 => $tebal, count($this->kop) + 2 => $tebal];
    }

    /** Teks selalu ditulis sebagai teks, supaya isian yang diawali "=" tidak dijalankan sebagai rumus. */
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return (new DefaultValueBinder)->bindValue($cell, $value);
    }
}
