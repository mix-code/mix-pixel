<?php

namespace MixCode\MixPixel;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use MixCode\MixPixel\Commands\MixPixelCommand;

class MixPixelServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('mix-pixel')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_mix_pixel_table')
            ->hasCommand(MixPixelCommand::class);
    }
}
