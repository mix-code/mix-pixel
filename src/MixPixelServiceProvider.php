<?php

namespace MixCode\MixPixel;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher as EventDispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use MixCode\MixPixel\Commands\DiagnoseCommand;
use MixCode\MixPixel\Core\Contracts\ConfigurationSource;
use MixCode\MixPixel\Core\Contracts\ConversionTracker;
use MixCode\MixPixel\Core\Contracts\CustomerDataResolver;
use MixCode\MixPixel\Core\Contracts\DeferredEventStore;
use MixCode\MixPixel\Core\Contracts\DriverRegistry;
use MixCode\MixPixel\Core\Contracts\EventIdGenerator;
use MixCode\MixPixel\Core\Contracts\ServerDeliveryTransport;
use MixCode\MixPixel\Core\Data\DeliveryResult;
use MixCode\MixPixel\Core\Data\DispatchReport;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use MixCode\MixPixel\Core\Delivery\CoreDispatcher;
use MixCode\MixPixel\Core\Delivery\InMemoryDriverRegistry;
use MixCode\MixPixel\Core\Enums\DeliveryStatus;
use MixCode\MixPixel\Core\Identity\IdentityHasher;
use MixCode\MixPixel\Core\Support\UuidEventIdGenerator;
use MixCode\MixPixel\Core\Tracking\DefaultsResolver;
use MixCode\MixPixel\Core\Tracking\DestinationResolver;
use MixCode\MixPixel\Drivers\Facebook\Browser\FacebookBrowserRenderer;
use MixCode\MixPixel\Drivers\Facebook\FacebookDriver;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookActionSourceMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookCustomDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookEventMapper;
use MixCode\MixPixel\Drivers\Facebook\Mapping\FacebookUserDataMapper;
use MixCode\MixPixel\Drivers\Facebook\Server\FacebookConversionsApiClient;
use MixCode\MixPixel\Drivers\TikTok\Browser\TikTokBrowserRenderer;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokEventSourceMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokPropertiesMapper;
use MixCode\MixPixel\Drivers\TikTok\Mapping\TikTokUserDataMapper;
use MixCode\MixPixel\Drivers\TikTok\Server\TikTokEventsApiClient;
use MixCode\MixPixel\Drivers\TikTok\TikTokDriver;
use MixCode\MixPixel\Laravel\Events\ConversionDispatched;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryCompleted;
use MixCode\MixPixel\Laravel\Events\ServerDeliveryFailed;
use MixCode\MixPixel\Laravel\Middleware\RestoreDeferredConversions;
use MixCode\MixPixel\Laravel\Support\AuthenticatedUserCustomerResolver;
use MixCode\MixPixel\Laravel\Support\BrowserScriptRenderer;
use MixCode\MixPixel\Laravel\Support\ConfigRepositoryAdapter;
use MixCode\MixPixel\Laravel\Support\LaravelServerDeliveryTransport;
use MixCode\MixPixel\Laravel\Support\SessionDeferredEventStore;
use MixCode\MixPixel\Laravel\View\Components\Events;
use MixCode\MixPixel\Laravel\View\Components\Scripts;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MixPixelServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('mix-pixel')
            ->hasConfigFile()
            ->hasViews()
            ->hasCommand(DiagnoseCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ConfigRepositoryAdapter::class, static function (Application $app): ConfigRepositoryAdapter {
            /** @var Repository $config */
            $config = $app->make(Repository::class);

            return new ConfigRepositoryAdapter($config);
        });

        $this->app->alias(ConfigRepositoryAdapter::class, ConfigurationSource::class);

        $this->app->singleton(EventIdGenerator::class, UuidEventIdGenerator::class);
        $this->app->singleton(IdentityHasher::class);
        $this->app->singleton(DriverRegistry::class, InMemoryDriverRegistry::class);

        $this->app->singleton(CustomerDataResolver::class, static fn (Application $app): CustomerDataResolver => new AuthenticatedUserCustomerResolver(
            auth: $app->make(AuthFactory::class),
            configuration: $app->make(ConfigRepositoryAdapter::class),
            container: $app,
        ));

        $this->app->singleton(FacebookDriver::class, static function (Application $app): FacebookDriver {
            $eventMapper = new FacebookEventMapper;
            $customDataMapper = new FacebookCustomDataMapper;

            return new FacebookDriver(
                browserRenderer: new FacebookBrowserRenderer($eventMapper, $customDataMapper),
                serverClient: new FacebookConversionsApiClient(
                    http: $app->make(HttpFactory::class),
                    eventMapper: $eventMapper,
                    actionSourceMapper: new FacebookActionSourceMapper,
                    userDataMapper: new FacebookUserDataMapper($app->make(IdentityHasher::class)),
                    customDataMapper: $customDataMapper,
                ),
            );
        });

        $this->app->singleton(TikTokDriver::class, static function (Application $app): TikTokDriver {
            $eventMapper = new TikTokEventMapper;
            $propertiesMapper = new TikTokPropertiesMapper;

            return new TikTokDriver(
                browserRenderer: new TikTokBrowserRenderer($eventMapper, $propertiesMapper),
                serverClient: new TikTokEventsApiClient(
                    http: $app->make(HttpFactory::class),
                    eventMapper: $eventMapper,
                    eventSourceMapper: new TikTokEventSourceMapper,
                    userDataMapper: new TikTokUserDataMapper($app->make(IdentityHasher::class)),
                    propertiesMapper: $propertiesMapper,
                ),
            );
        });

        $this->app->singleton(DefaultsResolver::class, static fn (Application $app): DefaultsResolver => new DefaultsResolver(
            $app->make(ConfigurationSource::class),
        ));

        $this->app->singleton(DestinationResolver::class, static fn (Application $app): DestinationResolver => new DestinationResolver(
            $app->make(ConfigurationSource::class),
        ));

        $this->app->scoped(BrowserEventCollector::class, static fn (): BrowserEventCollector => new BrowserEventCollector);

        $this->app->singleton(DeferredEventStore::class, static fn (Application $app): DeferredEventStore => new SessionDeferredEventStore(
            container: $app,
            configuration: $app->make(ConfigRepositoryAdapter::class),
        ));

        $this->app->singleton(ServerDeliveryTransport::class, static fn (Application $app): ServerDeliveryTransport => new LaravelServerDeliveryTransport(
            configuration: $app->make(ConfigRepositoryAdapter::class),
            bus: $app->make(BusDispatcher::class),
        ));

        $this->app->scoped(CoreDispatcher::class, static function (Application $app): CoreDispatcher {
            /** @var EventDispatcher $events */
            $events = $app->make(EventDispatcher::class);

            return new CoreDispatcher(
                configuration: $app->make(ConfigurationSource::class),
                registry: $app->make(DriverRegistry::class),
                destinations: $app->make(DestinationResolver::class),
                browserCollector: $app->make(BrowserEventCollector::class),
                deferredStore: $app->make(DeferredEventStore::class),
                serverTransport: $app->make(ServerDeliveryTransport::class),
                onDispatched: static function (DispatchReport $report) use ($events): void {
                    $events->dispatch(new ConversionDispatched($report));
                },
                onServerResult: static function (DeliveryResult $result) use ($events): void {
                    if ($result->status === DeliveryStatus::Delivered) {
                        $events->dispatch(new ServerDeliveryCompleted($result));

                        return;
                    }

                    if ($result->status->isFailure() || $result->status === DeliveryStatus::Unsupported) {
                        $events->dispatch(new ServerDeliveryFailed($result));
                    }
                },
            );
        });

        $this->app->scoped(BrowserScriptRenderer::class, static fn (Application $app): BrowserScriptRenderer => new BrowserScriptRenderer(
            configuration: $app->make(ConfigurationSource::class),
            registry: $app->make(DriverRegistry::class),
            destinations: $app->make(DestinationResolver::class),
            collector: $app->make(BrowserEventCollector::class),
            defaultsResolver: $app->make(DefaultsResolver::class),
            dispatcher: $app->make(CoreDispatcher::class),
            eventIdGenerator: $app->make(EventIdGenerator::class),
            customerResolver: $app->make(CustomerDataResolver::class),
            container: $app,
        ));

        $this->app->scoped(MixPixel::class, static fn (Application $app): MixPixel => new MixPixel(
            defaultsResolver: $app->make(DefaultsResolver::class),
            dispatcher: $app->make(CoreDispatcher::class),
            registry: $app->make(DriverRegistry::class),
            browserCollector: $app->make(BrowserEventCollector::class),
            scriptRenderer: $app->make(BrowserScriptRenderer::class),
            eventIdGenerator: $app->make(EventIdGenerator::class),
            customerResolver: $app->make(CustomerDataResolver::class),
        ));

        $this->app->alias(MixPixel::class, ConversionTracker::class);
    }

    public function packageBooted(): void
    {
        /** @var DriverRegistry $registry */
        $registry = $this->app->make(DriverRegistry::class);
        $registry->register($this->app->make(FacebookDriver::class));
        $registry->register($this->app->make(TikTokDriver::class));

        Blade::component('mix-pixel::scripts', Scripts::class);
        Blade::component('mix-pixel::events', Events::class);

        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('mix-pixel.restore-deferred', RestoreDeferredConversions::class);
    }
}
