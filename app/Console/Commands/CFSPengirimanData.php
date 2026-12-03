<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Http\Controllers\CFS\PengirimanDataCFSController;
use Throwable;

class CFSPengirimanData extends Command
{
    protected $signature = 'functions:cfsScheduler';

    protected $description = 'Scheduler pengiriman data CFS';

    public function handle()
    {
        // Gunakan channel khusus CFS
        $log = Log::channel('cfs');

        $log->info('========================================');
        $log->info('CFS Scheduler started', [
            'time' => now()->toDateTimeString()
        ]);

        try {
            $user = User::find(1);

            if (!$user) {
                throw new \RuntimeException('User ID 1 tidak ditemukan.');
            }

            Auth::login($user);

            $controller = new PengirimanDataCFSController();

            $functions = [
                'CoariKMS',
                'CodecoKMS',
                'CoariCont',
                'detilHouseBl',
            ];

            foreach ($functions as $function) {
                try {
                    $log->info("Starting {$function}");

                    $controller->{$function}();

                    $this->info("{$function} executed successfully.");

                    $log->info("{$function} executed successfully");
                } catch (Throwable $e) {
                    $this->error("{$function} failed: " . $e->getMessage());

                    $log->error("Error in {$function}", [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                    ]);

                    // Tetap lanjut ke fungsi berikutnya
                }
            }

        } catch (Throwable $e) {

            $log->critical('CFS Scheduler fatal error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->error($e->getMessage());

        } finally {
            Auth::logout();

            $log->info('CFS Scheduler finished', [
                'time' => now()->toDateTimeString()
            ]);

            $log->info('========================================');
        }

        return Command::SUCCESS;
    }
}
