<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use Illuminate\Database\Console\Seeds\SeedCommand;

/**
 * Laravel 11+ style: inherit SeedCommand signature, then append --country.
 */
class CustomSeedModern extends SeedCommand
{
    use RunsSeedsPerCountry;

    /**
     * @var string
     */
    protected $description = 'Seed all database with records';

    public function __construct()
    {
        parent::__construct(app('db'));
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
