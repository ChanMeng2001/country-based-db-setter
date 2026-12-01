<?php

namespace Karu\DBConnectionSetter\Console;

use DBConnectionHelper;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Symfony\Component\Console\Input\InputOption;

class CustomMigration extends MigrateCommand
{
    private $_country;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the database migrations';

    public function __construct()
    {
        // Do not declare/override $signature here. Inheriting MigrateCommand's
        // signature keeps options Laravel adds over time (--graceful,
        // --schema-only, --seeder, etc.) available to parent::handle().
        parent::__construct(app('migrator'), app('events'));
    }

    /**
     * Rename the inherited "migrate" command and append --country after the
     * parent definition is built (works for both $signature and legacy
     * getOptions()-based MigrateCommand versions).
     *
     * @return void
     */
    protected function configure()
    {
        parent::configure();

        $this->setName('migrate-all');

        if (! $this->getDefinition()->hasOption('country')) {
            $this->addOption(
                'country',
                null,
                InputOption::VALUE_OPTIONAL,
                'Run migration for provided country'
            );
        }
    }

    public function handle()
    {
        if ($this->option('country')) {
            $countries = DBConnectionHelper::countryListing()->where('country_code', $this->option('country'));
        } else {
            $countries = DBConnectionHelper::countryListing();
        }

        $exitCode = 0;

        foreach ($countries as $key => $country) {
            if (DBConnectionHelper::checkDBExists($country->country_code)) {
                $this->_country = $country->country_code;

                $result = parent::handle();

                if (is_int($result) && $result !== 0) {
                    $exitCode = $result;
                }
            }
        }

        return $exitCode;
    }

    /**
     * Prepare the migration database for running.
     *
     * @return void
     */
    protected function prepareDatabase()
    {
        DBConnectionHelper::setDBConnection($this->_country);

        dump('Database Connection : '.config('database.connections.currentHost.database'));

        if (! $this->migrator->repositoryExists()) {
            $this->call('migrate:install', array_filter([
                '--database' => 'currentHost',
            ]));
        }
    }
}
