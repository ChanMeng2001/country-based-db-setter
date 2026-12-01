<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use Illuminate\Database\Console\Migrations\MigrateCommand;

/**
 * Pre-Laravel 13 style: frozen $signature matching older MigrateCommand options.
 * Used when Framework::usesModernMigrateCommand() is false.
 */
class CustomMigrationLegacy extends MigrateCommand
{
    use RunsMigrationsPerCountry;

    /**
     * @var string
     */
    protected $signature = 'migrate-all
                {--database= : The database connection to use}
                {--force : Force the operation to run when in production}
                {--path=* : The path(s) to the migrations files to be executed}
                {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                {--schema-path= : The path to a schema dump file}
                {--pretend : Dump the SQL queries that would be run}
                {--seed : Indicates if the seed task should be re-run}
                {--seeder= : The class name of the root seeder}
                {--step : Force the migrations to be run so they can be rolled back individually}
                {--graceful : Return a successful exit code even if an error occurs}
                {--country= : Run migration for provided country}';

    /**
     * @var string
     */
    protected $description = 'Run the database migrations';

    public function __construct()
    {
        parent::__construct(app('migrator'), app('events'));
    }
}
