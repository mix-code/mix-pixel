<?php

namespace MixCode\MixPixel\Commands;

use Illuminate\Console\Command;

class MixPixelCommand extends Command
{
    public $signature = 'mix-pixel';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
