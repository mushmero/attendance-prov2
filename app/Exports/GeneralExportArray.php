<?php

declare(strict_types=1);

namespace App\Exports;

use Illuminate\Contracts\Support\Responsable;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GeneralExportArray implements FromArray, Responsable, WithHeadings
{
    use Exportable;

    /**
     * @param  array<int, string>  $heading
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function __construct(
        private array $heading,
        private array $rows,
        string $fileName,
        string $writerType
    ) {
        $this->fileName = $fileName;
        $this->writerType = $writerType;
        $this->rows = array_map(
            fn (array $row): array => array_map([$this, 'sanitizeCell'], $row),
            $rows
        );
    }

    /**
     * Prevent CSV/Excel formula injection by prefixing dangerous leading characters.
     */
    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->heading;
    }
}
