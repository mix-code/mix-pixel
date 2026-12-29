<?php

namespace MixCode\MixPixel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \MixCode\MixPixel\MixPixel
 */
class MixPixel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \MixCode\MixPixel\MixPixel::class;
    }
}
