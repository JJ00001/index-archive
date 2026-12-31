<?php

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Inertia\Testing\AssertableInertia as Assert;

it('shows each Report Date and ranks the Security against the whole Equity Snapshot', function (): void {
    $etf = Etf::factory()->urth()->create();
    $snapshots = EquitySnapshot::factory()->for($etf);
    $first = $snapshots->create(['report_date' => '2025-08-31']);
    $gap = $snapshots->create(['report_date' => '2025-11-30']);
    $latest = $snapshots->create(['report_date' => '2026-02-28']);

    $peer = Security::factory()->create();
    $apple = Security::factory()->apple()->create();
    EtfHolding::factory()->for($first)->for($apple)->create(['reported_weight' => 0]);
    EtfHolding::factory()->for($gap)->for($peer)->create();
    EtfHolding::factory()->for($latest)->create(['reported_weight' => '0.06']);
    EtfHolding::factory()->for($latest)->for($peer)->create(['reported_weight' => '0.04583218266946']);
    EtfHolding::factory()->for($latest)->for($apple)->create(['reported_weight' => '0.04583218266946']);
    EtfHolding::factory()->for($apple)->create();

    $this->get(route('etfs.securities.show', [$etf, $apple]))->assertInertia(fn (Assert $page) => $page
        ->component('SecurityHistory')
        ->where('etf.ticker', 'URTH')
        ->where('displayName', $apple->display_name)
        ->where('isin', $apple->isin)
        ->where('history', [
            ['reportDate' => '2026-02-28', 'rank' => 3, 'reportedWeight' => '0.04583218266946'],
            ['reportDate' => '2025-11-30', 'rank' => null, 'reportedWeight' => null],
            ['reportDate' => '2025-08-31', 'rank' => 1, 'reportedWeight' => '0.00000000000000'],
        ])
    );
});

it('keeps identically named Securities without an ISIN separate', function (): void {
    $etf = Etf::factory()->urth()->create();
    $security = Security::factory()->state(['isin' => null, 'display_name' => 'CONTRA CYBERARK']);
    $first = $security->create();
    $older = EquitySnapshot::factory()->for($etf)->create(['report_date' => '2025-11-30']);
    $latest = EquitySnapshot::factory()->for($etf)->create(['report_date' => '2026-02-28']);
    EtfHolding::factory()->for($older)->for($first)->create();
    EtfHolding::factory()->for($latest)->for($security)->create();

    $this->get(route('etfs.securities.show', [$etf, $first]))->assertInertia(fn (Assert $page) => $page
        ->where('isin', null)
        ->where('history.0.reportedWeight', null)
        ->where('history.1.rank', 1)
    );
});

it('returns 404 for a Security only held by another ETF', function (): void {
    $etf = Etf::factory()->urth()->create();
    EquitySnapshot::factory()->for($etf)->create();
    $holding = EtfHolding::factory()->create();

    $this->get(route('etfs.securities.show', [$etf, $holding->security_id]))->assertNotFound();
});
