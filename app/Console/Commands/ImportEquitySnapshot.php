<?php

namespace App\Console\Commands;

use App\Http\Services\HoldingImport\ImportEquitySnapshotAction;
use Brick\Math\Exception\MathException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use UnexpectedValueException;

#[Signature('nport:import {ticker : ETF ticker} {archive* : Paths to local SEC N-PORT ZIPs}')]
#[Description('Import Equity Snapshots for an ETF from one or more N-PORT archives')]
class ImportEquitySnapshot extends Command
{
    public function handle(ImportEquitySnapshotAction $import): int
    {
        $ticker = strtoupper($this->argument('ticker'));
        $status = self::SUCCESS;
        foreach ((array) $this->argument('archive') as $path) {
            try {
                $snapshot = $import->handle($ticker, $path);
            } catch (UnexpectedValueException|MathException $exception) {
                $this->error(basename($path).': '.$exception->getMessage());
                $status = self::FAILURE;

                continue;
            }

            $date = $snapshot->report_date->toDateString();
            $this->info($snapshot->wasRecentlyCreated
                ? "Imported {$ticker} {$date} with {$snapshot->etfHoldings()->count()} ETF Holdings."
                : "{$ticker} {$date} already imported.");
        }

        return $status;
    }
}
