<?php

namespace App\Http\Controllers;

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use Illuminate\Http\Request;
use Inertia\Response;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $snapshots = EquitySnapshot::whereRelation('etf', 'sec_series_id', Etf::SERIES_IDS['URTH'])
            ->latest('report_date')
            ->get(['id', 'etf_id', 'report_date'])
            ->keyBy(fn (EquitySnapshot $snapshot): string => $snapshot->report_date->toDateString());

        $date = $request->query('date', $snapshots->keys()->first());
        abort_if($date !== null && (! is_string($date) || ! $snapshots->has($date)), 404);

        $snapshot = $snapshots->get($date);
        $holdings = $snapshot?->etfHoldings()
            ->with('security:id,display_name,isin')
            ->orderByDesc('reported_weight')
            ->orderBy('security_id')
            ->get(['security_id', 'reported_weight'])
            ->map(fn (EtfHolding $holding, int $index): array => [
                'rank' => $index + 1,
                'securityId' => $holding->security_id,
                'displayName' => $holding->security->display_name,
                'isin' => $holding->security->isin,
                'reportedWeight' => $holding->reported_weight,
            ]);

        return inertia('Dashboard', [
            'etfId' => $snapshot?->etf_id,
            'reportDates' => $snapshots->keys(),
            'reportDate' => $date,
            'holdings' => $holdings ?? [],
        ])->withViewData([
            'seo' => new SEOData(
                title: 'Track global index composition',
                description: 'IndexArchive tracks how major market indices change over time across countries, sectors, and companies.',
            ),
        ]);
    }
}
