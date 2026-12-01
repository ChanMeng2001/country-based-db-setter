<?php

namespace Karu\DBConnectionSetter\Console;

use DBConnectionHelper;
use Illuminate\Queue\Console\RetryCommand;

class CustomQueueRetry extends RetryCommand
{
    /**
     * @param  mixed  $worker  Ignored; kept so Lumen callers can pass WorkCommand-style deps.
     * @param  mixed  $cache   Ignored; RetryCommand does not use these.
     */
    public function __construct($worker = null, $cache = null)
    {
        if (is_string($this->signature)) {
            $this->signature .= "{--country=0 : Work to run for particular country}";
        }

        parent::__construct();
    }

    public function handle()
    {
        try {
            if ($this->option('country') && $this->option('country') != '0') {
                $countries = [DBConnectionHelper::getCountry(strtoupper($this->option('country')), 'country_code')];
            } else {
                $countries = DBConnectionHelper::countryListing();
            }

            foreach ($countries as $key => $country) {
                if (DBConnectionHelper::checkDBExists($country->country_code)) {
                    parent::handle();
                }
            }
        } catch (\Exception $e) {
            dump('Country Code not found.');
        }
    }
}
