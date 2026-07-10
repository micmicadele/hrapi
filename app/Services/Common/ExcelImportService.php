<?php

namespace App\Services\Common;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExcelImportService
{
    public function extractRowsFromRequest(Request $request, string $field = 'file'): array
    {
        $file = $request->file($field);

        if (!$file instanceof UploadedFile) {
            throw new InvalidArgumentException('Invalid or empty data from Excel');
        }

        return $this->extractRows($file);
    }

    public function extractRows(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, true);

        if (empty($data)) {
            return [];
        }

        $headers = array_shift($data);

        return array_map(function ($row) use ($headers) {
            return array_combine($headers, $row);
        }, $data);
    }

    public function assertRequiredHeaders(array $rows, array $requiredHeaders): void
    {
        $headers = $this->headers($rows);
        $missingHeaders = array_diff($requiredHeaders, $headers);

        if (!empty($missingHeaders)) {
            throw new InvalidArgumentException(
                'Missing required headers: ' . implode(', ', $missingHeaders)
            );
        }
    }

    private function headers(array $rows): array
    {
        if (empty($rows)) {
            throw new InvalidArgumentException('Invalid or empty data from Excel');
        }

        $firstRow = $rows[0];

        if (is_array($firstRow)) {
            return array_keys($firstRow);
        }

        if (is_object($firstRow)) {
            return array_keys(get_object_vars($firstRow));
        }

        throw new InvalidArgumentException('Invalid or empty data from Excel');
    }
}
