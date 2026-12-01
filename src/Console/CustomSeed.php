<?php

namespace Karu\DBConnectionSetter\Console;

use Illuminate\Database\Console\Seeds\SeedCommand;
use Karu\DBConnectionSetter\Console\Compat\CustomSeedLegacy;
use Karu\DBConnectionSetter\Console\Compat\CustomSeedModern;
use Karu\DBConnectionSetter\Support\Framework;

/**
 * Factory entry point for db:seed-all.
 *
 * Resolves Legacy ($name + getOptions) vs Modern (inherit parent signature)
 * based on the host Illuminate major version.
 */
class CustomSeed
{
    /**
     * @return SeedCommand
     */
    public static function make()
    {
        if (Framework::usesModernSeedCommand()) {
            return new CustomSeedModern;
        }

        return new CustomSeedLegacy;
    }
}
