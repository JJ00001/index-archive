<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('home');
Route::get('/etfs/{etf}/securities/{security}', [SecurityController::class, 'show'])->name('etfs.securities.show');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
