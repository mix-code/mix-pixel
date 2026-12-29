<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('core does not depend on concrete drivers')
    ->expect('MixCode\MixPixel\Core')
    ->not->toUse('MixCode\MixPixel\Drivers');

arch('core does not depend on laravel facades')
    ->expect('MixCode\MixPixel\Core')
    ->not->toUse('Illuminate\Support\Facades');

arch('facebook driver does not depend on tiktok driver')
    ->expect('MixCode\MixPixel\Drivers\Facebook')
    ->not->toUse('MixCode\MixPixel\Drivers\TikTok');

arch('tiktok driver does not depend on facebook driver')
    ->expect('MixCode\MixPixel\Drivers\TikTok')
    ->not->toUse('MixCode\MixPixel\Drivers\Facebook');

arch('core enums are string-backed enums')
    ->expect('MixCode\MixPixel\Core\Enums')
    ->toBeStringBackedEnums();
