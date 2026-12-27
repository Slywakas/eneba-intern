<?php

use App\Http\Controllers\CrawlerController;
use App\Http\Controllers\PageController;
use App\Services\Pages\Guide;
use Illuminate\Support\Facades\Route;

/*
 * Everything outside /api. These routes do not start a session, so robots that read the
 * whole site do not fill the sessions table.
 */

Route::get('/robots.txt', [CrawlerController::class, 'robots']);
Route::get('/sitemap.xml', [CrawlerController::class, 'sitemap']);
Route::get('/llms.txt', [CrawlerController::class, 'llms']);
Route::permanentRedirect('/llm.txt', '/llms.txt'); // a common misspelling
Route::get('/store.md', [CrawlerController::class, 'store']);
Route::get('/product/{slug}.md', [CrawlerController::class, 'product']);
Route::get(Guide::PATH.'.md', [CrawlerController::class, 'guide']);

Route::get('/', [PageController::class, 'home']);
Route::get('/store', [PageController::class, 'store']);
Route::get('/product/{slug}', [PageController::class, 'product']);
Route::get(Guide::PATH, [PageController::class, 'guide']);
Route::get('/{page}', [PageController::class, 'app'])
    ->where('page', 'cart|login|register|orders|orders/[^/]+|account|account/(orders|security|referrals)');

Route::fallback([PageController::class, 'notFound']);
