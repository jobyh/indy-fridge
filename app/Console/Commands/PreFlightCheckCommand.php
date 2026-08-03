<?php

namespace App\Console\Commands;

use App\Models\Beer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PreFlightCheckCommand extends Command
{
    protected $signature = 'app:pre-flight';

    protected $description = 'Make sure the environment looks sensible before building static site';

    public function handle()
    {
        if (Beer::count() === 0) {
            $message = 'No beers found';

            Log::error($message);
            $this->error($message);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
