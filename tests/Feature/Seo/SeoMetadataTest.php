<?php

use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config([
        'app.url' => 'https://indexarchive.org',
    ]);

    URL::forceRootUrl(config('app.url'));
    URL::forceScheme('https');
});

function getSeoPage(string $uri): TestResponse
{
    return test()
        ->withServerVariables([
            'HTTP_HOST' => 'indexarchive.org',
            'HTTPS' => 'on',
        ])
        ->get($uri);
}

it('renders homepage seo metadata', function (): void {
    $response = getSeoPage('/');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->missing('indices')
    );
    $response->assertSee('<title data-inertia>Track global index composition - IndexArchive</title>', false);
    $response->assertSee('<meta name="description" content="IndexArchive tracks how major market indices change over time across countries, sectors, and companies.">',
        false);
    $response->assertSee('href="https://indexarchive.org"', false);
    $response->assertSee('<meta name="robots" content="max-snippet:-1,max-image-preview:large,max-video-preview:-1">',
        false);
    $response->assertSee('favicon.svg', false);
    $response->assertDontSee('fonts.bunny.net');
});

it('marks query variants as noindex follow', function (): void {
    $response = getSeoPage('/?ref=test');

    $response->assertOk();
    $response->assertSee('<meta name="robots" content="noindex,follow">', false);
    $response->assertSee('href="https://indexarchive.org"', false);
});

it('renders a sitemap for the public pages', function (): void {
    $response = getSeoPage('/sitemap.xml');

    $response->assertOk();
    $response->assertHeader('content-type', 'text/xml; charset=UTF-8');
    $response->assertSee('<loc>https://indexarchive.org</loc>', false);
    $response->assertDontSee('/companies');
    $response->assertDontSee('/indices');
});

it('ships a crawlable robots file', function (): void {
    $robots = file_get_contents(public_path('robots.txt'));

    expect($robots)->toContain('Allow: /')
        ->toContain('Disallow: /api/')
        ->toContain('Disallow: /up')
        ->toContain('Sitemap: https://indexarchive.org/sitemap.xml');
});
