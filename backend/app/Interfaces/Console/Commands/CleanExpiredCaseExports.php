<?php

declare(strict_types=1);

namespace App\Interfaces\Console\Commands;

use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanExpiredCaseExports extends Command
{
    protected $signature = 'exports:clean-expired';

    protected $description = 'Delete expired case export files and their records.';

    public function handle(): int
    {
        $expired = CaseExportRecord::query()
            ->where('status', 'ready')
            ->where('expires_at', '<=', CarbonImmutable::now())
            ->get();

        foreach ($expired as $export) {
            if ($export->file_path !== null) {
                Storage::disk('local')->delete($export->file_path);
            }

            $export->delete();
        }

        $this->info("Removed {$expired->count()} expired export(s).");

        return self::SUCCESS;
    }
}
