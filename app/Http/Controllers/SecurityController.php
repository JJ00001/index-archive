<?php

namespace App\Http\Controllers;

use App\Models\EquitySnapshot;
use App\Models\Etf;
use App\Models\EtfHolding;
use App\Models\Security;
use Inertia\Response;

class SecurityController extends Controller
{
    public function show(Etf $etf, Security $security): Response
    {
        $snapshots = $etf->equitySnapshots()->latest('report_date')->get(['id', 'report_date']);

        $ranked = EtfHolding::whereIn('equity_snapshot_id', $snapshots->modelKeys())
            ->select(['equity_snapshot_id', 'security_id', 'reported_weight'])
            ->selectRaw('row_number() over (partition by equity_snapshot_id order by reported_weight desc, security_id) as holding_rank');

        $holdings = EtfHolding::fromSub($ranked, 'ranked_holdings')
            ->where('security_id', $security->id)
            ->get()->keyBy('equity_snapshot_id');

        abort_if($holdings->isEmpty(), 404);

        return inertia('SecurityHistory', [
            'etf' => $etf->only('name', 'ticker'),
            'displayName' => $security->display_name,
            'isin' => $security->isin,
            'history' => $snapshots->map(function (EquitySnapshot $snapshot) use ($holdings): array {
                $holding = $holdings->get($snapshot->id);

                return [
                    'reportDate' => $snapshot->report_date->toDateString(),
                    'rank' => $holding?->holding_rank,
                    'reportedWeight' => $holding?->reported_weight,
                ];
            }),
        ]);
    }
}
