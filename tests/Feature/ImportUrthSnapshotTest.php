<?php

use App\Http\Services\HoldingImport\ImportUrthSnapshotAction;
use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('nport');
});

function urthArchive(array $overrides = []): string
{
    $tables = array_replace_recursive(require __DIR__.'/../Fixtures/urth.php', $overrides);
    $path = Storage::disk('nport')->path($tables['SUBMISSION'][1][0].'.zip');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($tables as $table => $rows) {
        $zip->addFromString($table.'.tsv', implode("\r\n", array_map(fn (array $row): string => implode("\t", $row), $rows)));
    }
    $zip->close();

    return $path;
}

it('imports multiple archives in either order and skips repeated filings', function (bool $backfill): void {
    $november = '0001410368-26-006941';
    $older = urthArchive([
        'FUND_REPORTED_INFO' => [2 => [0 => $november]],
        'SUBMISSION' => [1 => [0 => $november, 1 => '23-JAN-2026', 4 => '30-NOV-2025']],
        'FUND_REPORTED_HOLDING' => [1 => [0 => $november, 2 => 'Older name', 3 => '5.007392365526']],
    ]);
    $newer = urthArchive();

    $paths = $backfill ? [$newer, $older] : [$older, $newer];
    $this->artisan('nport:import-urth', ['archive' => $paths])->assertSuccessful();
    $this->artisan('nport:import-urth', ['archive' => $paths])
        ->expectsOutputToContain('already imported')
        ->assertSuccessful();

    $apple = Security::where('isin', 'US0378331005')->sole();
    $snapshots = Etf::sole()->equitySnapshots()->orderBy('report_date')->get();
    expect($snapshots)->toHaveCount(2)
        ->and($apple->display_name)->toBe('Apple Inc')
        ->and($snapshots[0]->etfHoldings()->whereBelongsTo($apple)->sole()->reported_weight)->toBe('0.05007392365526')
        ->and($snapshots[1]->etfHoldings()->whereBelongsTo($apple)->sole()->reported_weight)->toBe('0.04583218266946');
})->with(['oldest first' => false, 'newest first' => true]);

it('reports a failed archive and continues with the next one', function (): void {
    $missing = Storage::disk('nport')->path('missing.zip');

    $this->artisan('nport:import-urth', ['archive' => [$missing, urthArchive()]])
        ->expectsOutputToContain('missing.zip')
        ->expectsOutputToContain('Imported URTH 2026-02-28')
        ->assertFailed();

    expect(EquitySnapshot::sole()->etfHoldings()->count())->toBe(3);
});

it('imports URTH equities once, including preferred shares and a holding without an ISIN', function (): void {
    $archive = ['archive' => urthArchive()];
    $this->artisan('nport:import-urth', $archive)
        ->expectsOutput('Imported URTH 2026-02-28 with 3 ETF Holdings.')
        ->assertSuccessful();
    $snapshot = EquitySnapshot::sole();

    $this->artisan('nport:import-urth', $archive)
        ->expectsOutput('URTH 2026-02-28 already imported.')
        ->assertSuccessful();

    expect(Etf::sole()->ticker)->toBe('URTH')
        ->and(EquitySnapshot::sole()->is($snapshot))->toBeTrue()
        ->and($snapshot->report_date->toDateString())->toBe('2026-02-28')
        ->and($snapshot->accession_number)->toBe('0001410368-26-039490')
        ->and(Security::count())->toBe(3)
        ->and(Security::whereNull('isin')->sole()->display_name)->toBe('CONTRA CYBERARK SOFTWA')
        ->and($snapshot->etfHoldings()->with('security')->get()->pluck('reported_weight', 'security.display_name')->sortKeys()->all())
        ->toBe([
            'Apple Inc' => '0.04583218266946',
            'CONTRA CYBERARK SOFTWA' => '0.00002657882751',
            'Volkswagen AG' => '0.00027302119705',
        ]);
});

it('preserves the latest display name when importing another date', function (string $date, string $expected): void {
    $apple = Security::factory()->apple()->create(['display_name' => 'Other name']);
    $snapshot = EquitySnapshot::factory()->for(Etf::factory()->urth())->create(['report_date' => $date]);
    EtfHolding::factory()->for($snapshot)->for($apple)->create();

    $import = new ImportUrthSnapshotAction;
    $imported = $import->handle(urthArchive());

    expect($imported->etf->is($snapshot->etf))->toBeTrue()
        ->and($apple->refresh()->display_name)->toBe($expected)
        ->and($apple->etfHoldings)->toHaveCount(2);
})->with([
    'backfill' => ['2026-05-31', 'Other name'],
    'newer filing' => ['2025-11-30', 'Apple Inc'],
]);

it('combines long Reported Positions across currencies without rounding or double counting identifiers', function (): void {
    $path = urthArchive([
        'FUND_REPORTED_HOLDING' => [
            1 => [2 => 'Smurfit WestRock PLC', 3 => '.016115516526', 6 => 'GBP'],
            2 => [2 => 'SMURFIT WESTROCK PLC', 3 => '.018107493976'],
        ],
        'IDENTIFIERS' => [
            2 => [1 => 'IE00028FXN24'],
            3 => [1 => 'IE00028FXN24'],
            4 => [1 => 'IE00028FXN24'],
        ],
    ]);

    $snapshot = (new ImportUrthSnapshotAction)->handle($path);
    $security = Security::where('isin', 'IE00028FXN24')->sole();

    expect($snapshot->etfHoldings()->count())->toBe(2)
        ->and($security->display_name)->toBe('Smurfit WestRock PLC')
        ->and($security->etfHoldings()->sole()->reported_weight)->toBe('0.00034223010502');
});

it('keeps Reported Positions without an ISIN separate even when their names match', function (): void {
    $path = urthArchive([
        'FUND_REPORTED_HOLDING' => [2 => [2 => 'Apple Inc']],
        'IDENTIFIERS' => [3 => [1 => '']],
    ]);

    $snapshot = (new ImportUrthSnapshotAction)->handle($path);

    expect($snapshot->etfHoldings()->count())->toBe(3)
        ->and(Security::whereNull('isin')->count())->toBe(2);
});

it('leaves no partial snapshot for an unusable filing', function (array $changes): void {
    $this->artisan('nport:import-urth', ['archive' => urthArchive($changes)])->assertFailed();

    expect(Etf::count())->toBe(0)
        ->and(EquitySnapshot::count())->toBe(0)
        ->and(Security::count())->toBe(0);
})->with([
    'missing URTH' => [['FUND_REPORTED_INFO' => [2 => [2 => 'S000000002']]]],
    'multiple URTH filings' => [['FUND_REPORTED_INFO' => [1 => [2 => 'S000035395']]]],
    'invalid ISIN' => [['IDENTIFIERS' => [1 => [1 => 'INVALID']]]],
    'amendment' => [['SUBMISSION' => [1 => [2 => 'NPORT-P/A']]]],
    'invalid report date' => [['SUBMISSION' => [1 => [4 => '31-FEB-2026']]]],
    'missing ISIN column' => [['IDENTIFIERS' => [0 => [1 => 'UNKNOWN']]]],
    'extra field in holding' => [['FUND_REPORTED_HOLDING' => [1 => [7 => 'extra']]]],
    'invalid percentage' => [['FUND_REPORTED_HOLDING' => [2 => [3 => 'N/A']]]],
    'conflicting identifiers' => [['IDENTIFIERS' => [4 => [1 => 'DE0007664039']]]],
    'conflicting equity categories' => [['IDENTIFIERS' => [1 => [1 => 'US0378331005']], 'FUND_REPORTED_HOLDING' => [3 => [2 => 'Apple Inc']]]],
    'conflicting names' => [['IDENTIFIERS' => [2 => [1 => 'US0378331005']]]],
    'conflicting directions' => [['IDENTIFIERS' => [2 => [1 => 'US0378331005']], 'FUND_REPORTED_HOLDING' => [2 => [2 => 'Apple Inc', 5 => 'Short']]]],
    'duplicate position ID' => [['FUND_REPORTED_HOLDING' => [2 => [1 => '167714349']]]],
    'negative weight hidden by aggregation' => [['IDENTIFIERS' => [2 => [1 => 'US0378331005']], 'FUND_REPORTED_HOLDING' => [2 => [2 => 'Apple Inc', 3 => '-1']]]],
]);

it('refuses to replace a different filing for the same report date', function (): void {
    $original = EquitySnapshot::factory()->for(Etf::factory()->urth())->create(['report_date' => '2026-02-28']);
    $this->artisan('nport:import-urth', ['archive' => urthArchive()])->assertFailed();

    expect(EquitySnapshot::sole()->accession_number)->toBe($original->accession_number);
});
