<?php

namespace App\Console\Commands;
use App\Http\Controllers\cesa\BackController;
use Illuminate\Console\Command;

class TrackingBc extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'functions:trackingBc';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */

    private function logSendError($process, \Throwable $e)
    {
        file_put_contents(
            storage_path('logs/tracking-bc-error.log'),
            '[' . now() . '] ' . $process . ' ERROR: ' . $e->getMessage() . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    public function handle()
    {
        $controller = new BackController(); 
    
        try {
            $controller->apiTrackingIn();
            $this->info('sendContainer executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in sendContainer: ' . $e->getMessage());
        }

        try {
            $controller->apiTrackingOut();
            $this->info('sendContainer executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in sendContainer: ' . $e->getMessage());
        }

        try {
            $controller->coariCont();
            $this->info('Coari executed successfully.');
        } catch (\Throwable $e) {
            $this->logSendError('Coari Container', $e);
        }
        
        try {
            $controller->codecoCont();
            $this->info('Codeco executed successfully.');
        } catch (\Throwable $e) {
            $this->logSendError('Codeco Container', $e);
        }
        
        try {
            $controller->coariKms();
            $this->info('Coari KMS executed successfully.');
        } catch (\Throwable $e) {
            $this->logSendError('Coari KMS', $e);
        }
        
        try {
            $controller->codecoKms();
            $this->info('Codeco KMS executed successfully.');
        } catch (\Throwable $e) {
            $this->logSendError('Codeco KMS', $e);
        }

        try {
            $controller->sppbGet();
            $this->info('SPPB executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in SPPB: ' . $e->getMessage());
        }

        try {
            $controller->bc23Get();
            $this->info('SPPBBC23 executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in SPPBBC23: ' . $e->getMessage());
        }

        try {
            $controller->pabeanGet();
            $this->info('Pabean executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in Pabean: ' . $e->getMessage());
        }

        try {
            $controller->spjmGet();
            $this->info('SPJM executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in SPJM: ' . $e->getMessage());
        }

        try {
            $controller->plpGet();
            $this->info('PLP executed successfully.');
        } catch (\Exception $e) {
            \Log::error('Error in PLP: ' . $e->getMessage());
        }
    
        $this->info('All trackingBc have been executed successfully!');
        \Log::info('functions:trackingBc executed at ' . now());
    }
}
