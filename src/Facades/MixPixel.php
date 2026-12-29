<?php

namespace MixCode\MixPixel\Facades;

use Illuminate\Support\Facades\Facade;
use MixCode\MixPixel\Core\Contracts\ConversionTracker;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Contracts\DriverContract;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Data\CustomEvent;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Enums\ConversionEvent;
use MixCode\MixPixel\Core\Tracking\ConversionBuilder;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\MixPixel as MixPixelManager;
use MixCode\MixPixel\Testing\FakeConversionTracker;

/**
 * @method static ConversionBuilder track(ConversionEvent|CustomEvent $event, ?float $value = null, ?string $currency = null)
 * @method static void withoutAutoPageView()
 * @method static void withAutoPageView()
 * @method static void registerDriver(DriverContract $driver)
 * @method static DriverRegistry registry()
 * @method static BrowserEventCollector browserCollector()
 * @method static string renderScripts()
 * @method static string renderEvents()
 *
 * @see MixPixelManager
 */
class MixPixel extends Facade
{
    public static function fake(): FakeConversionTracker
    {
        $defaults = app()->bound(DefaultsResolver::class)
            ? app(DefaultsResolver::class)->resolve()
            : null;

        $customerResolver = app()->bound(CustomerDataResolver::class)
            ? app(CustomerDataResolver::class)
            : null;

        $fake = new FakeConversionTracker(
            defaults: $defaults,
            customerResolver: $customerResolver,
        );

        static::swap($fake);
        app()->instance(ConversionTracker::class, $fake);

        return $fake;
    }

    protected static function getFacadeAccessor(): string
    {
        return ConversionTracker::class;
    }
}
