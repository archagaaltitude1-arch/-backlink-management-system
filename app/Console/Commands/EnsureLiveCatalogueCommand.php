<?php

namespace App\Console\Commands;

use App\Support\LiveCatalogue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogue:ensure-live')]
#[Description('Store the live niche publishers when the public catalogue is empty')]
class EnsureLiveCatalogueCommand extends Command
{
    public function handle(LiveCatalogue $catalogue): int
    {
        $catalogue->ensure();

        $this->info('The live publisher catalogue is ready.');

        return self::SUCCESS;
    }
}
