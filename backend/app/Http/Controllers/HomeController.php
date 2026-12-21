<?php

namespace App\Http\Controllers;

use App\Models\HomeBlock;
use App\Services\Home\BannerService;
use App\Services\Home\BestSellerService;
use App\Services\Home\CategoryService;
use App\Services\Home\DealService;
use App\Services\Home\GiftCardService;
use App\Services\Home\NewReleaseService;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    /** Block key in the database => the service that supplies its content. */
    private const SERVICES = [
        'banners' => BannerService::class,
        'categories' => CategoryService::class,
        'best-sellers' => BestSellerService::class,
        'deals' => DealService::class,
        'gift-cards' => GiftCardService::class,
        'new-releases' => NewReleaseService::class,
    ];

    /** The structure of the homepage. The content of each block is requested separately. */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => HomeBlock::query()
                ->whereIn('key', array_keys(self::SERVICES))
                ->orderBy('position')
                ->get(['key', 'layout', 'title', 'link']),
        ]);
    }

    public function show(string $key): JsonResponse
    {
        abort_unless(isset(self::SERVICES[$key]), 404);

        return response()->json(['data' => app(self::SERVICES[$key])->items()]);
    }
}
