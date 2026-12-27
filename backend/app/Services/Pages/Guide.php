<?php

namespace App\Services\Pages;

use App\Services\OfferRecommender;
use App\Services\OrderService;
use App\Services\ReferralService;
use Illuminate\Support\Str;

/** The "How it works" page: one Markdown file for the website, robots and AI assistants. */
class Guide
{
    public const PATH = '/how-it-works';

    /** The rules come from the code that applies them, so the text cannot become outdated. */
    public function markdown(): string
    {
        return strtr(file_get_contents(resource_path('content/how-it-works.md')), [
            '{trusted_rating}' => (string) OfferRecommender::TRUSTED_RATING,
            '{reservation_minutes}' => (string) OrderService::RESERVATION_MINUTES,
            '{missed_payments}' => (string) OrderService::MAX_MISSED_PER_HOUR,
            '{reward_percent}' => (string) ReferralService::REWARD_PERCENT,
        ]);
    }

    public function html(): string
    {
        return Str::markdown($this->markdown());
    }
}
