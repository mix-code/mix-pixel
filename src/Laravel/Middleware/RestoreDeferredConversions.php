<?php

namespace MixCode\MixPixel\Laravel\Middleware;

use Closure;
use Illuminate\Http\Request;
use MixCode\MixPixel\Core\Contracts\DeferredEventStore;
use MixCode\MixPixel\Core\Delivery\BrowserEventCollector;
use Symfony\Component\HttpFoundation\Response;

final class RestoreDeferredConversions
{
    public function __construct(
        private readonly DeferredEventStore $deferredStore,
        private readonly BrowserEventCollector $browserCollector,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $this->deferredStore->isAvailable()) {
            foreach ($this->deferredStore->consumeAll() as $payload) {
                $this->browserCollector->push($payload);
            }
        }

        return $next($request);
    }
}
