<?php

namespace App\Services\Home;

use App\Models\Banner;

class BannerService implements BlockService
{
    public function items(): array
    {
        return Banner::query()
            ->orderBy('position')
            ->get(['id', 'title', 'text', 'button', 'link', 'color_from', 'color_to'])
            ->toArray();
    }
}
