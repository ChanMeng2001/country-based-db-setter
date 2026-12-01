<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use DBConnectionHelper;
use Symfony\Component\Console\Input\InputOption;

trait RunsMigrationsPerCountry
{
    /**
     * @var string|null
     */
    private $_country;

    /**
     * Rename the command and ensure --country exists after the parent
     * definition is built.
     *
     * @return void
     */
    protected function configureCountryOption()
    {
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

    /**
     * @return int
     */
    public function handle()
    {
        if ($this->option('country')) {
            $countries = DBConnectionHelper::countryListing()->where('country_code', $this->option('country'));
        } else {
            $countries = DBConnectionHelper::countryListing();
        }

        $exitCode = 0;

        foreach ($countries as $country) {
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
