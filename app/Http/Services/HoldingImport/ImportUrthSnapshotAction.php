<?php

namespace App\Http\Services\HoldingImport;

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use UnexpectedValueException;

class ImportUrthSnapshotAction
{
    private const SERIES_ID = 'S000035395';

    public function handle(string $path): EquitySnapshot
    {
        $archive = new NportArchive($path);
        $filing = $archive->filing(self::SERIES_ID);
        $existing = EquitySnapshot::where('accession_number', $filing['accession_number'])->first();
        if ($existing) {
            return $existing;
        }

        $holdings = $archive->equities($filing['accession_number']);

        return DB::transaction(function () use ($filing, $holdings): EquitySnapshot {
            $etf = Etf::firstOrCreate(['sec_series_id' => self::SERIES_ID], [
                'name' => $filing['name'], 'ticker' => 'URTH',
            ]);

            if ($etf->equitySnapshots()->whereDate('report_date', $filing['report_date'])->exists()) {
                throw new UnexpectedValueException("A different URTH Filing already exists for {$filing['report_date']}.");
            }

            $snapshot = $etf->equitySnapshots()->create([
                'report_date' => $filing['report_date'], 'accession_number' => $filing['accession_number'],
            ]);
            $this->storeHoldings($snapshot, $holdings);

            return $snapshot;
        });
    }

    private function storeHoldings(EquitySnapshot $snapshot, array $holdings): void
    {
        $identified = collect($holdings)->whereNotNull('isin');
        if ($duplicate = $identified->duplicatesStrict('isin')->first()) {
            throw new UnexpectedValueException("Duplicate ISIN in Equity Snapshot: {$duplicate}");
        }

        $securities = Security::whereIn('isin', $identified->pluck('isin'));
        $newer = (clone $securities)->whereHas('etfHoldings.equitySnapshot', function (Builder $query) use ($snapshot): void {
            $query->whereDate('report_date', '>', $snapshot->report_date);
        })->pluck('isin');

        $names = $identified->keyBy('isin')->except($newer)->select(['isin', 'display_name']);
        Security::upsert($names->values()->all(), ['isin'], ['display_name']);
        $ids = $securities->pluck('id', 'isin');

        $rows = [];
        foreach ($holdings as $holding) {
            $rows[] = [
                'equity_snapshot_id' => $snapshot->id,
                'security_id' => $holding['isin'] === null
                    ? Security::create(['display_name' => $holding['display_name']])->id
                    : $ids[$holding['isin']],
                'reported_weight' => $holding['reported_weight'],
            ];
        }

        EtfHolding::query()->fillAndInsert($rows);
    }
}
