<?php

namespace App\Support\Spreadsheet;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

final class SimpleXlsxReader
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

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

        $xpath = $this->xpath($xml);
        $strings = [];

        foreach ($xpath->query('//m:si') ?: [] as $si) {
            $parts = [];
            foreach ($xpath->query('.//m:t', $si) ?: [] as $textNode) {
                $parts[] = $textNode->textContent ?? '';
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
        $xpath = $this->xpath($xml);
        $rows = [];

        foreach ($xpath->query('//m:sheetData/m:row') ?: [] as $rowNode) {
            $cellsByIndex = [];

            foreach ($xpath->query('m:c', $rowNode) ?: [] as $cell) {
                if (! $cell instanceof \DOMElement) {
                    continue;
                }

                $ref = $cell->getAttribute('r');
                $columnIndex = $this->columnIndex($ref);
                $type = $cell->getAttribute('t');
                $valueNodes = $xpath->query('m:v', $cell);
                $raw = ($valueNodes !== false && $valueNodes->length > 0)
                    ? (string) ($valueNodes->item(0)?->textContent ?? '')
                    : '';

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

    private function xpath(string $xml): DOMXPath
    {
        $dom = new DOMDocument;
        $dom->loadXML($xml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('m', self::NS);

        return $xpath;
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