<?php

use Illuminate\Support\ServiceProvider;
use MixCode\MixPixel\MixPixelServiceProvider;

it('registers the package service provider and merges default configuration', function () {
    expect(app()->getLoadedProviders())->toHaveKey(MixPixelServiceProvider::class);

    $config = config('mix-pixel');

    expect($config)->toBeArray()
        ->and($config['enabled'])->toBeTrue()
        ->and($config['defaults']['drivers'])->toBe(['facebook', 'tiktok'])
        ->and($config['defaults']['delivery'])->toBe(['browser', 'server'])
        ->and($config['defaults']['source'])->toBe('website')
        ->and($config['deferred']['missing_session'])->toBe('skip')
        ->and($config['queue']['enabled'])->toBeFalse()
        ->and($config['drivers'])->toHaveKeys(['facebook', 'tiktok'])
        ->and($config['drivers']['facebook']['destinations']['default']['test_events']['enabled'])->toBeFalse()
        ->and($config['drivers']['tiktok']['destinations']['default']['test_events']['enabled'])->toBeFalse();
});

it('registers the config publish tag', function () {
    $paths = ServiceProvider::pathsToPublish(MixPixelServiceProvider::class, 'mix-pixel-config');

    expect($paths)->not->toBeEmpty()
        ->and(str_replace('\\', '/', (string) array_key_first($paths)))->toContain('config/mix-pixel.php');
});
