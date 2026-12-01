<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use Illuminate\Database\Console\Migrations\MigrateCommand;

/**
 * Laravel 13+ style: inherit MigrateCommand's signature so options Laravel
 * adds over time (--graceful, --schema-only, etc.) stay available to parent::handle().
 */
class CustomMigrationModern extends MigrateCommand
{
    use RunsMigrationsPerCountry;

    /**
     * @var string
     */
    protected $description = 'Run the database migrations';

    public function __construct()
    {
        // Do not declare/override $signature here.
        parent::__construct(app('migrator'), app('events'));
    }

    /**
     * @return void
     */
    protected function configure()
    {
        parent::configure();

        $this->configureCountryOption();
    }
}
