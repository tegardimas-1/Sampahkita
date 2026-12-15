<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payouts:sync', function (): void {
    $service = app(\App\Services\XenditPayoutService::class);
    $ledger = app(\App\Services\BalanceLedgerService::class);

    $withdrawals = \App\Models\BalanceWithdrawal::query()
        ->whereIn('status', [
            \App\Models\BalanceWithdrawal::STATUS_QUEUED,
            \App\Models\BalanceWithdrawal::STATUS_PROCESSED,
            \App\Models\BalanceWithdrawal::STATUS_PROCESSING,
        ])
        ->get();

    foreach ($withdrawals as $withdrawal) {
        $result = $service->getPayout($withdrawal);
        if (! $result) {
            continue;
        }

        DB::transaction(function () use ($withdrawal, $result, $ledger): void {
            $locked = \App\Models\BalanceWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            $status = $result['status'];

            if (in_array($locked->status, [
                \App\Models\BalanceWithdrawal::STATUS_COMPLETED,
                \App\Models\BalanceWithdrawal::STATUS_FAILED,
                \App\Models\BalanceWithdrawal::STATUS_REJECTED,
            ], true)) {
                return;
            }

            $locked->update([
                'status' => $status,
                'failure_reason' => $status === \App\Models\BalanceWithdrawal::STATUS_FAILED
                    ? 'Xendit melaporkan payout gagal saat sinkronisasi berkala.'
                    : null,
                'completed_at' => $status === \App\Models\BalanceWithdrawal::STATUS_COMPLETED ? now() : null,
            ]);

            if ($status === \App\Models\BalanceWithdrawal::STATUS_FAILED) {
                $ledger->credit(
                    $locked->user,
                    $locked->reservedAmount(),
                    \App\Models\BalanceEntry::TYPE_REFUND,
                    'Pengembalian saldo penarikan '.$locked->id.' berdasarkan sinkronisasi Xendit',
                    $locked,
                );
            }
        });
    }

    $this->info('Sinkronisasi payout selesai.');
})->purpose('Sinkronkan status payout Xendit');

Artisan::command('app:backup {--keep=14}', function (): void {
    $directory = storage_path('app/backups');
    File::ensureDirectoryExists($directory);

    $timestamp = now()->format('Y-m-d_His');
    $archivePath = $directory.'/sampahkita-'.$timestamp.'.zip';
    $zip = new ZipArchive;

    if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        $this->error('Ekstensi ZipArchive tidak tersedia.');
        return;
    }

    $databasePath = config('database.connections.sqlite.database');
    if (is_string($databasePath) && File::exists($databasePath)) {
        $zip->addFile($databasePath, 'database/database.sqlite');
    }

    $photoDirectory = storage_path('app/waste-photos');
    if (File::isDirectory($photoDirectory)) {
        foreach (File::allFiles($photoDirectory) as $file) {
            $relativePath = str_replace($photoDirectory.DIRECTORY_SEPARATOR, '', $file->getPathname());
            $zip->addFile($file->getPathname(), 'storage/app/waste-photos/'.$relativePath);
        }
    }

    $zip->close();

    $archives = collect(File::files($directory))
        ->filter(fn ($file) => str_ends_with($file->getFilename(), '.zip'))
        ->sortByDesc(fn ($file) => $file->getMTime())
        ->skip((int) $this->option('keep'))
        ->each(fn ($file) => File::delete($file->getPathname()));

    $this->info('Backup dibuat: '.$archivePath);
})->purpose('Backup database SQLite dan foto setoran');

Schedule::command('payouts:sync')->everyTenMinutes();
Schedule::command('app:backup')->dailyAt('02:00');
