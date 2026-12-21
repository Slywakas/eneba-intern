<?php

namespace App\Enums;

enum ProductSort: string
{
    case Relevance = 'relevance';
    case Popular = 'popular';
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case Discount = 'discount';
    case Newest = 'newest';
}
