<?php

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

it('tracks the same security across report dates with exact fractional weights', function (): void {
    $etf = Etf::factory()->urth()->create();
    $apple = Security::factory()->apple()->create();
    $snapshots = EquitySnapshot::factory()->for($etf)->createMany([
        ['report_date' => '2025-11-30', 'accession_number' => '0001410368-26-006941'],
        ['report_date' => '2026-02-28', 'accession_number' => '0001410368-26-039490'],
    ]);

    $holdings = EtfHolding::factory()->for($apple);
    $holdings->for($snapshots[0])->create(['reported_weight' => '0.05007392365526']);
    $holdings->for($snapshots[1])->create(['reported_weight' => '0.04583218266946']);

    [$first, $second] = $etf->equitySnapshots()->with('etfHoldings.security')->orderBy('report_date')->get();
    $latest = $second->etfHoldings->sole();

    expect($first->etfHoldings->sole()->reported_weight)->toBe('0.05007392365526')
        ->and($latest->reported_weight)->toBe('0.04583218266946')
        ->and($latest->security->is($apple))->toBeTrue()
        ->and($latest->equitySnapshot->report_date->toDateString())->toBe('2026-02-28')
        ->and($second->etf->is($etf))->toBeTrue()
        ->and($apple->etfHoldings)->toHaveCount(2);
});

it('keeps securities without an ISIN distinct in the same snapshot', function (): void {
    $snapshot = EquitySnapshot::factory()->create();
    $securities = Security::factory()->count(2)->create(['isin' => null, 'display_name' => 'CONTRA CYBERARK SOFTWA']);

    foreach ($securities as $security) {
        EtfHolding::factory()->for($snapshot)->for($security)->create();
    }

    expect($snapshot->etfHoldings->pluck('security_id')->unique())->toHaveCount(2);
});

it('rejects duplicate SEC series IDs', function (): void {
    Etf::factory()->urth()->create();
    Etf::factory()->create(['sec_series_id' => 'S000035395']);
})->throws(UniqueConstraintViolationException::class);

it('rejects duplicate non-null ISINs', function (): void {
    Security::factory()->apple()->create();
    Security::factory()->create(['isin' => 'US0378331005']);
})->throws(UniqueConstraintViolationException::class);

it('allows the same report date across ETFs but only once per ETF', function (): void {
    $snapshot = EquitySnapshot::factory()->create();
    $sameDate = EquitySnapshot::factory()->state(['report_date' => $snapshot->report_date]);
    $sameDate->create();

    expect(fn () => $sameDate->for($snapshot->etf)->create())->toThrow(UniqueConstraintViolationException::class);
});

it('rejects a filing used by two snapshots', function (): void {
    $snapshot = EquitySnapshot::factory()->create();
    EquitySnapshot::factory()->create(['accession_number' => $snapshot->accession_number]);
})->throws(UniqueConstraintViolationException::class);

it('rejects duplicate holdings of the same security in a snapshot', function (): void {
    $holding = EtfHolding::factory()->create();
    EtfHolding::factory()->for($holding->equitySnapshot)->for($holding->security)->create();
})->throws(UniqueConstraintViolationException::class);

it('accepts both endpoints of the weight range', function (string $weight): void {
    $holding = EtfHolding::factory()->create(['reported_weight' => $weight]);

    expect($holding->refresh()->reported_weight)->toBe($weight);
})->with(['0.00000000000000', '1.00000000000000']);

it('rejects weights outside the fractional range', function (string $weight): void {
    EtfHolding::factory()->create(['reported_weight' => $weight]);
})->with(['-0.00000000000001', '1.00000000000001'])->throws(QueryException::class);

it('removes only the holdings of a deleted snapshot', function (): void {
    $holding = EtfHolding::factory()->create();
    $other = EtfHolding::factory()->for($holding->security)->create();

    $holding->equitySnapshot->delete();

    $this->assertModelMissing($holding);
    $this->assertModelExists($other);
    $this->assertModelExists($holding->security);
});
