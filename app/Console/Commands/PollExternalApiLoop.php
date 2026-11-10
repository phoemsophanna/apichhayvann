<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TradingApiService;
use Illuminate\Support\Facades\Cache;
use App\Events\PriceUpdated;
use App\Models\PriceHistory;
use Illuminate\Support\Facades\Log;

class PollExternalApiLoop extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'poll:external';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll external trading API continuously';

    /**
     * Execute the console command.
     */
    public function handle(TradingApiService $service)
    {
        $this->info('External API polling started');

        while (true) {
            try {
                $data = $service->fetch();

                if ($data) {
                    Cache::put('external_latest', $data, 10);

                    broadcast(new PriceUpdated($data));
                }

            } catch (Throwable $e) {
                Log::error('External API polling failed', [
                    'message' => $e->getMessage(),
                ]);

                // Wait longer after an error
                sleep(5);

                continue;
            }

            // Poll every 3 seconds after each request
            sleep(3);
        }

        return self::SUCCESS;
    }
}
