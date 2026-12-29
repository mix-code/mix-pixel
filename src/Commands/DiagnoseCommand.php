<?php

namespace MixCode\MixPixel\Commands;

use Illuminate\Console\Command;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Enums\Driver;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;

final class DiagnoseCommand extends Command
{
    public $signature = 'mix-pixel:diagnose';

    public $description = 'Inspect MixPixel configuration, defaults, and driver readiness without exposing secrets.';

    public function handle(
        ConfigurationSource $configuration,
        DefaultsResolver $defaultsResolver,
        DestinationResolver $destinationResolver,
        DriverRegistry $registry,
    ): int {
        $defaults = $defaultsResolver->resolve();

        $this->line('MixPixel Diagnostics');
        $this->line('Global enabled: '.($configuration->isEnabled() ? 'Yes' : 'No'));
        $this->line('Default drivers: '.implode(', ', array_map(static fn (Driver $d): string => $d->value, $defaults->drivers)));
        $this->line('Default delivery: '.implode(', ', array_map(static fn ($m): string => $m->value, $defaults->deliveryMethods)));
        $this->line('Default source: '.$defaults->source->value);
        $this->line('Default currency: '.($defaults->currency ?? '(none)'));
        $this->line('Queue enabled: '.($configuration->isQueueEnabled() ? 'Yes' : 'No'));
        $this->line('Auto PageView: '.($configuration->isAutoPageViewEnabled() ? 'Enabled' : 'Disabled'));
        $this->line('Auto-identify authenticated user: '.((bool) config('mix-pixel.identity.auto_resolve_authenticated_user', true) ? 'Yes' : 'No'));
        $this->line('Missing session policy: '.$configuration->missingSessionBehavior());

        $rows = [];

        foreach (Driver::cases() as $driver) {
            $registered = $registry->has($driver) ? 'Yes' : 'No';
            $destinations = $destinationResolver->availableDestinations($driver);

            if ($destinations === []) {
                $rows[] = [
                    $driver->value,
                    $registered,
                    '(none)',
                    'Disabled',
                    'No',
                    'No',
                    'OFF',
                ];

                continue;
            }

            foreach ($destinations as $name) {
                $config = $destinationResolver->resolve($driver, $name);
                $status = match (true) {
                    ! $config->enabled => 'Disabled',
                    ! $config->hasValidTestEventsConfig() => 'Invalid (missing test_event_code)',
                    $config->isConfiguredForServer() => 'Configured (Browser + Server)',
                    $config->isConfiguredForBrowser() => 'Configured (Browser only)',
                    default => 'Incomplete',
                };

                $rows[] = [
                    $driver->value,
                    $registered,
                    $name,
                    $status,
                    $config->pixelId !== null ? 'Yes' : 'No',
                    $config->accessToken !== null ? 'Yes' : 'No',
                    $config->testEventsEnabled ? 'ON (disable before production)' : 'OFF',
                ];
            }
        }

        $this->table(
            ['Driver', 'Registered', 'Destination', 'Status', 'Pixel ID', 'Access Token', 'Test Events'],
            $rows,
        );

        return self::SUCCESS;
    }
}
