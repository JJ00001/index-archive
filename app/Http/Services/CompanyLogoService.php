<?php

namespace App\Http\Services;

use Illuminate\Support\Facades\Storage;

class CompanyLogoService
{
    public function url(?string $isin, bool $hasStoredLogo = false): ?string
    {
        if (! preg_match('/\A[A-Z]{2}[A-Z0-9]{9}[0-9]\z/', $isin ?? '')) {
            return null;
        }

        if ($hasStoredLogo) {
            return Storage::disk()->url("logos/{$isin}.png");
        }

        $clientId = config('app.brandfetch_api_key');

        if (app()->isLocal() || blank($clientId)) {
            return null;
        }

        return "https://cdn.brandfetch.io/{$isin}/fallback/404?".http_build_query(['c' => $clientId]);
    }
}
