<?php

namespace App\Services\Home;

/** Supplies the content of one homepage block. */
interface BlockService
{
    /** @return list<array<string, mixed>> an empty list hides the block */
    public function items(): array;
}
