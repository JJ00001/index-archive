<?php

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Inertia\Testing\AssertableInertia as Assert;

it('shows an empty archive before the first URTH import', function (): void {
    EtfHolding::factory()->create();

    $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('reportDate', null)
        ->has('reportDates', 0)
        ->has('holdings', 0)
    );
});

it('defaults to the latest URTH snapshot and ranks individual securities by reported weight', function (): void {
    $urth = Etf::factory()->urth()->create();
    $latest = EquitySnapshot::factory()->for($urth)->create(['report_date' => '2026-02-28']);
    $older = EquitySnapshot::factory()->for($urth)->create(['report_date' => '2025-11-30']);
    EquitySnapshot::factory()->create(['report_date' => '2026-05-31']);

    $apple = Security::factory()->apple()->create();
    $unknown = Security::factory()->create(['isin' => null]);
    EtfHolding::factory()->for($latest)->for($unknown)->create(['reported_weight' => '0.00002657882751']);
    EtfHolding::factory()->for($latest)->for($apple)->create(['reported_weight' => '0.04583218266946']);
    EtfHolding::factory()->for($older)->for($apple)->create(['reported_weight' => '0.05007392365526']);

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('etfId', $urth->id)
        ->where('holdings.0.securityId', $apple->id)
        ->where('reportDates', ['2026-02-28', '2025-11-30'])
        ->where('reportDate', '2026-02-28')
        ->has('holdings', 2)
        ->where('holdings.0.displayName', $apple->display_name)
        ->where('holdings.0.isin', $apple->isin)
        ->where('holdings.0.reportedWeight', '0.04583218266946')
        ->where('holdings.1.rank', 2)
        ->where('holdings.1.isin', null)
    );

    $this->get(route('home', ['date' => '2025-11-30']))->assertInertia(fn (Assert $page) => $page
        ->where('reportDate', '2025-11-30')
        ->has('holdings', 1)
        ->where('holdings.0.reportedWeight', '0.05007392365526')
    );

    $this->get(route('home', ['date' => '2026-05-31']))->assertNotFound();
});
