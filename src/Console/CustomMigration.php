<?php

namespace Karu\DBConnectionSetter\Console;

use Illuminate\Database\Console\Migrations\MigrateCommand;
use Karu\DBConnectionSetter\Console\Compat\CustomMigrationLegacy;
use Karu\DBConnectionSetter\Console\Compat\CustomMigrationModern;
use Karu\DBConnectionSetter\Support\Framework;

/**
 * Factory entry point for migrate-all.
 *
 * Resolves Legacy (frozen $signature) vs Modern (inherit parent signature)
 * based on the host Illuminate major version.
 */
class CustomMigration
{
    /**
     * @return MigrateCommand
     */
    public static function make()
    {
        if (Framework::usesModernMigrateCommand()) {
            return new CustomMigrationModern;
        }

        return new CustomMigrationLegacy;
    }
}
