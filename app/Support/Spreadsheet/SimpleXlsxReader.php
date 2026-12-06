<?php

namespace App\Support\Spreadsheet;

use RuntimeException;
use ZipArchive;

final class SimpleXlsxReader
{
    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    public function read(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('فایل اکسل یافت نشد.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('فایل اکسل قابل خواندن نیست.');
        }

        $sharedStrings = $this->sharedStrings($zip);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('برگه اول فایل اکسل یافت نشد.');
        }

        $rows = $this->parseSheet($sheetXml, $sharedStrings);

        if ($rows === []) {
            throw new RuntimeException('فایل اکسل خالی است.');
        }

        $headerRow = array_shift($rows);
        $headers = array_map(fn ($value) => trim((string) ($value ?? '')), $headerRow);

        $assocRows = [];
        foreach ($rows as $row) {
            $assoc = [];
            $nonEmpty = false;
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }
                $value = $row[$index] ?? null;
                $value = is_string($value) ? trim($value) : $value;
                if ($value !== null && $value !== '') {
                    $nonEmpty = true;
                }
                $assoc[$header] = $value === '' ? null : $value;
            }
            if ($nonEmpty) {
                $assocRows[] = $assoc;
            }
        }

        return [
            'headers' => $headers,
            'rows' => $assocRows,
        ];
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $document = simplexml_load_string($xml);
        if ($document === false) {
            return [];
        }

        $document->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $strings = [];

        foreach ($document->xpath('//m:si') ?: [] as $si) {
            $si->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $parts = [];
            foreach ($si->xpath('.//m:t') ?: [] as $textNode) {
                $parts[] = (string) $textNode;
            }
            $strings[] = implode('', $parts);
        }

        return $strings;
    }

    /**
     * @return list<list<string|null>>
     */
    private function parseSheet(string $xml, array $sharedStrings): array
    {
        $document = simplexml_load_string($xml);
        if ($document === false) {
            return [];
        }

        $document->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rows = [];

        foreach ($document->xpath('//m:sheetData/m:row') ?: [] as $rowNode) {
            $rowNode->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $cellsByIndex = [];

            foreach ($rowNode->xpath('m:c') ?: [] as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $columnIndex = $this->columnIndex($ref);
                $type = (string) ($cell['t'] ?? '');
                $valueNode = $cell->xpath('m:v');
                $raw = isset($valueNode[0]) ? (string) $valueNode[0] : '';

                if ($type === 's' && $raw !== '' && ctype_digit($raw)) {
                    $raw = $sharedStrings[(int) $raw] ?? '';
                }

                $cellsByIndex[$columnIndex] = $raw;
            }

            if ($cellsByIndex === []) {
                continue;
            }

            $max = max(array_keys($cellsByIndex));
            $normalized = [];
            for ($i = 0; $i <= $max; $i++) {
                $normalized[] = $cellsByIndex[$i] ?? null;
            }

            $rows[] = $normalized;
        }

        return $rows;
    }

    private function columnIndex(string $cellReference): int
    {
        $letters = preg_replace('/\d+/', '', $cellReference) ?: '';
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }
}