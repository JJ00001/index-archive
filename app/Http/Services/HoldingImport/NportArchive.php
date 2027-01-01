<?php

namespace App\Http\Services\HoldingImport;

use Brick\Math\BigDecimal;
use DateTimeImmutable;
use UnexpectedValueException;
use ZipArchive;

class NportArchive
{
    private ZipArchive $zip;

    public function __construct(string $path)
    {
        $this->zip = new ZipArchive;
        if (! is_file($path) || $this->zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new UnexpectedValueException("Cannot open archive: {$path}");
        }
    }

    public function filing(string $seriesId): array
    {
        $funds = $this->rows('FUND_REPORTED_INFO', 'SERIES_ID', [$seriesId => true], 'ACCESSION_NUMBER', 'SERIES_NAME');
        if (count($funds) !== 1 || trim($funds[0]['SERIES_NAME']) === '') {
            throw new UnexpectedValueException("Expected one fund for {$seriesId}.");
        }

        $accession = $funds[0]['ACCESSION_NUMBER'];
        if (! preg_match('/^\d{10}-\d{2}-\d{6}$/', $accession)) {
            throw new UnexpectedValueException("Invalid accession number: {$accession}");
        }

        $filings = $this->rows('SUBMISSION', 'ACCESSION_NUMBER', [$accession => true], 'REPORT_DATE', 'SUB_TYPE');
        if (count($filings) !== 1 || $filings[0]['SUB_TYPE'] !== 'NPORT-P') {
            throw new UnexpectedValueException("Expected one original N-PORT Filing for {$accession}.");
        }

        $date = DateTimeImmutable::createFromFormat('!d-M-Y', $filings[0]['REPORT_DATE']);
        if (! $date || strtoupper($date->format('d-M-Y')) !== $filings[0]['REPORT_DATE']) {
            throw new UnexpectedValueException("Invalid Report Date for {$accession}.");
        }

        return ['name' => $funds[0]['SERIES_NAME'], 'accession_number' => $accession, 'report_date' => $date->format('Y-m-d')];
    }

    public function equities(string $accession): array
    {
        $rows = $this->rows('FUND_REPORTED_HOLDING', 'ACCESSION_NUMBER', [$accession => true],
            'HOLDING_ID', 'ASSET_CAT', 'ISSUER_NAME', 'PERCENTAGE', 'PAYOFF_PROFILE');

        $positions = [];
        foreach ($rows as $row) {
            if (! in_array($row['ASSET_CAT'], ['EC', 'EP'], true)) {
                continue;
            }

            $id = $row['HOLDING_ID'];
            if (isset($positions[$id]) || ! ctype_digit($id) || trim($row['ISSUER_NAME']) === '') {
                throw new UnexpectedValueException("Invalid or duplicate Reported Position: {$id}");
            }

            $weight = BigDecimal::of($row['PERCENTAGE'])->dividedBy(100, 14);
            if ($weight->isNegative() || $weight->isGreaterThan(1)) {
                throw new UnexpectedValueException("Invalid percentage for Reported Position {$id}.");
            }

            $positions[$id] = [
                'category' => $row['ASSET_CAT'],
                'direction' => $row['PAYOFF_PROFILE'],
                'display_name' => $row['ISSUER_NAME'],
                'reported_weight' => (string) $weight,
                'isin' => null,
            ];
        }

        if (! $positions) {
            throw new UnexpectedValueException("No equities found for {$accession}.");
        }

        foreach ($this->rows('IDENTIFIERS', 'HOLDING_ID', $positions, 'IDENTIFIER_ISIN') as $row) {
            $id = $row['HOLDING_ID'];
            $isin = trim($row['IDENTIFIER_ISIN']);
            if ($isin === '' || $isin === 'N/A') {
                continue;
            }
            if (! preg_match('/^[A-Z]{2}[A-Z0-9]{9}[0-9]$/', $isin) || ! in_array($positions[$id]['isin'], [null, $isin], true)) {
                throw new UnexpectedValueException("Invalid or conflicting ISIN for Reported Position {$id}.");
            }

            $positions[$id]['isin'] = $isin;
        }

        return $this->buildEtfHoldings($positions);
    }

    private function buildEtfHoldings(array $positions): array
    {
        $holdings = [];
        foreach ($positions as $id => $position) {
            $key = $position['isin'] ?? $id;
            if (! isset($holdings[$key])) {
                $holdings[$key] = $position;

                continue;
            }

            $holdings[$key] = $this->mergeReportedPositionIntoHolding($holdings[$key], $position);
        }

        return $holdings;
    }

    private function mergeReportedPositionIntoHolding(array $holding, array $position): array
    {
        if ($holding['direction'] !== 'Long' || $position['direction'] !== 'Long'
            || $holding['category'] !== $position['category']
            || strcasecmp($holding['display_name'], $position['display_name']) !== 0) {
            throw new UnexpectedValueException("Conflicting Reported Positions for ISIN {$holding['isin']}.");
        }

        $holding['reported_weight'] = (string) BigDecimal::of($holding['reported_weight'])
            ->plus($position['reported_weight']);

        return $holding;
    }

    private function rows(string $table, string $key, array $keys, string ...$required): array
    {
        $stream = $this->zip->getStream("{$table}.tsv");
        if (! $stream) {
            throw new UnexpectedValueException("Missing {$table}.tsv.");
        }

        $headers = explode("\t", rtrim((string) fgets($stream), "\r\n"));
        $index = array_search($key, $headers, true);
        if ($index === false || array_diff($required, $headers)) {
            throw new UnexpectedValueException("Missing required columns in {$table}.tsv.");
        }

        $rows = [];
        while (($line = fgets($stream)) !== false) {
            $line = rtrim($line, "\r\n");
            $value = explode("\t", $line, $index + 2)[$index] ?? null;
            if (! isset($keys[$value])) {
                continue;
            }

            $fields = explode("\t", $line);
            if (count($fields) !== count($headers)) {
                throw new UnexpectedValueException("Malformed row in {$table}.tsv.");
            }
            $rows[] = array_combine($headers, $fields);
        }
        fclose($stream);

        return $rows;
    }
}
