<?php

namespace App\Console\Commands;

use App\Http\Services\HoldingImport\ImportUrthSnapshotAction;
use Brick\Math\Exception\MathException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use UnexpectedValueException;

#[Signature('nport:import-urth {archive : Path to a local SEC N-PORT ZIP}')]
#[Description('Import one URTH Equity Snapshot from an N-PORT archive')]
class ImportUrthSnapshot extends Command
{
    public function handle(ImportUrthSnapshotAction $import): int
    {
        try {
            $snapshot = $import->handle($this->argument('archive'));
        } catch (UnexpectedValueException|MathException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $date = $snapshot->report_date->toDateString();
        $this->info($snapshot->wasRecentlyCreated
            ? "Imported URTH {$date} with {$snapshot->etfHoldings()->count()} ETF Holdings."
            : "URTH {$date} already imported.");

        return self::SUCCESS;
    }
}
