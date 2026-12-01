<?php

namespace Karu\DBConnectionSetter\Console\Compat;

use Illuminate\Database\Console\Seeds\SeedCommand;
use Symfony\Component\Console\Input\InputOption;

/**
 * Pre-Laravel 11 style: $name + getOptions().
 */
class CustomSeedLegacy extends SeedCommand
{
    use RunsSeedsPerCountry;

    /**
     * @var string
     */
    protected $name = 'db:seed-all';

    /**
     * @var string
     */
    protected $description = 'Seed all database with records';

    public function __construct()
    {
        parent::__construct(app('db'));
    }

    /**
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['class', null, InputOption::VALUE_OPTIONAL, 'The class name of the root seeder', 'DatabaseSeeder'],
            ['database', null, InputOption::VALUE_OPTIONAL, 'The database connection to seed'],
            ['force', null, InputOption::VALUE_NONE, 'Force the operation to run when in production'],
            ['country', null, InputOption::VALUE_OPTIONAL, 'Run seed for provided country'],
        ];
    }
}
