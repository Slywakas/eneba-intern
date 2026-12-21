<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\HomeBlock;
use Illuminate\Database\Seeder;

class HomeSeeder extends Seeder
{
    private const BLOCKS = [
        ['banners', 'banners', null, null],
        ['categories', 'categories', null, null],
        ['best-sellers', 'products', 'Best-selling games', '/store?type=game'],
        ['deals', 'products', 'Biggest discounts', '/store?type=game,dlc&sort=discount'],
        ['gift-cards', 'products', 'Popular gift cards', '/store?type=gift_card'],
        ['new-releases', 'products', 'Newest releases', '/store?type=game,dlc&sort=newest'],
    ];

    private const BANNERS = [
        ['Winter deals are here', 'Hundreds of offers from rated sellers. Compare the prices and pick yours.', 'See the deals', '/store?type=game,dlc&sort=discount', '#0f0530', '#e0245e'],
        ['Return to the Lands Between', 'Elden Ring and its expansion', 'Explore', '/store?search=elden+ring', '#1b1408', '#b8862f'],
        ['Game Pass Ultimate', 'One subscription, many games', 'Compare offers', '/store?search=game+pass', '#0b2e10', '#6bd13f'],
        ['Top up your wallet', 'Steam, PSN, Xbox and more', 'Gift cards', '/store?type=gift_card', '#04206b', '#2f7fe0'],
    ];

    public function run(): void
    {
        foreach (self::BLOCKS as $position => [$key, $layout, $title, $link]) {
            HomeBlock::create(compact('key', 'layout', 'title', 'link', 'position'));
        }

        foreach (self::BANNERS as $position => [$title, $text, $button, $link, $from, $to]) {
            Banner::create([
                'title' => $title,
                'text' => $text,
                'button' => $button,
                'link' => $link,
                'color_from' => $from,
                'color_to' => $to,
                'position' => $position,
            ]);
        }
    }
}
