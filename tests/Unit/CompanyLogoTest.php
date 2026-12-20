<?php

use App\Http\Services\CompanyLogoService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class);

it('prefers a stored logo over Brandfetch', function (): void {
    config(['filesystems.default' => 'public', 'app.brandfetch_api_key' => 'test-client']);
    Storage::fake('public');

    expect((new CompanyLogoService)->url('US1234567890', hasStoredLogo: true))
        ->toBe(Storage::disk()->url('logos/US1234567890.png'));
});

it('returns the Brandfetch URL when no stored logo exists', function (): void {
    config(['app.brandfetch_api_key' => 'test-client']);

    expect((new CompanyLogoService)->url('US1234567890'))
        ->toBe('https://cdn.brandfetch.io/US1234567890/fallback/404?c=test-client');
});

it('skips Brandfetch without a client ID', function (): void {
    config(['app.brandfetch_api_key' => null]);

    expect((new CompanyLogoService)->url('US1234567890'))->toBeNull();
});

it('skips Brandfetch during local development', function (): void {
    $this->app->detectEnvironment(fn (): string => 'local');
    config(['app.brandfetch_api_key' => 'test-client']);

    expect((new CompanyLogoService)->url('US1234567890'))->toBeNull();
});

it('ignores missing and malformed identifiers', function (?string $isin): void {
    config(['app.brandfetch_api_key' => 'test-client']);

    expect((new CompanyLogoService)->url($isin))->toBeNull();
})->with([null, '', 'N/A', '000000000']);
