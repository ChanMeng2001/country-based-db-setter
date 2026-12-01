<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use DBConnectionHelper;
use Symfony\Component\Console\Input\InputOption;

trait RunsSeedsPerCountry
{
    /**
     * @var string|null
     */
    private $_country;

    /**
     * @return void
     */
    protected function configureCountryOption()
    {
        $this->setName('db:seed-all');

        if (! $this->getDefinition()->hasOption('country')) {
            $this->addOption(
                'country',
                null,
                InputOption::VALUE_OPTIONAL,
                'Run seed for provided country'
            );
        }
    }

    /**
     * @return int|mixed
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
            $this->error("Seed for country database : $country->country_code");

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
     * @return string
     */
    protected function getDatabase()
    {
        DBConnectionHelper::setDBConnection($this->_country);

        dump('Database Connection : '.config('database.connections.currentHost.database'));

        return 'currentHost';
    }
}
