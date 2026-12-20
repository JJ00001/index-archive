<?php

namespace App\Http\Controllers;

use Inertia\Response;
use RalphJSmit\Laravel\SEO\Support\SEOData;

class DashboardController extends Controller
{
    public function index(): Response
    {
        return inertia('Dashboard')->withViewData([
            'seo' => new SEOData(
                title: 'Track global index composition',
                description: 'IndexArchive tracks how major market indices change over time across countries, sectors, and companies.',
            ),
        ]);
    }
}
