<?php

namespace MixCode\MixPixel\Laravel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use MixCode\MixPixel\Laravel\Support\BrowserScriptRenderer;

final class Scripts extends Component
{
    public function __construct(
        private readonly BrowserScriptRenderer $renderer,
    ) {}

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'mix-pixel::components.scripts';

        return view($viewName, [
            'scripts' => $this->renderer->renderScripts(),
        ]);
    }
}
