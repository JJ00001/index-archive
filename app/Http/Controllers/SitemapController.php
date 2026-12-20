<?php

namespace App\Http\Controllers;

use Spatie\Sitemap\Sitemap;

class SitemapController extends Controller
{
    public function __invoke(): Sitemap
    {
        return Sitemap::create()->add(route('home'));
    }
}
