<?php

namespace App\Console\Commands;

use App\Http\Services\HoldingImport\ImportUrthSnapshotAction;
use Brick\Math\Exception\MathException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use UnexpectedValueException;

#[Signature('nport:import-urth {archive* : Paths to local SEC N-PORT ZIPs}')]
#[Description('Import URTH Equity Snapshots from one or more N-PORT archives')]
class ImportUrthSnapshot extends Command
{
    public function handle(ImportUrthSnapshotAction $import): int
    {
        $status = self::SUCCESS;
        foreach ((array) $this->argument('archive') as $path) {
            try {
                $snapshot = $import->handle($path);
            } catch (UnexpectedValueException|MathException $exception) {
                $this->error(basename($path).': '.$exception->getMessage());
                $status = self::FAILURE;

                continue;
            }

            $date = $snapshot->report_date->toDateString();
            $this->info($snapshot->wasRecentlyCreated
                ? "Imported URTH {$date} with {$snapshot->etfHoldings()->count()} ETF Holdings."
                : "URTH {$date} already imported.");
        }

        return $status;
    }
}
