<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDataBackupController extends Controller
{
    public function index(): View
    {
        abort_unless(DB::connection()->getDriverName() === 'mysql', 501, 'Cadangan database saat ini hanya mendukung MySQL.');

        return view('admin.backups.index');
    }

    public function download(Request $request, AuditLogService $audit): StreamedResponse
    {
        $connection = DB::connection();
        abort_unless($connection->getDriverName() === 'mysql', 501, 'Cadangan database saat ini hanya mendukung MySQL.');

        $excludedTables = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];
        $tables = collect($connection->select('SHOW FULL TABLES'))
            ->filter(fn (object $row): bool => strtoupper((string) array_values((array) $row)[1]) === 'BASE TABLE')
            ->map(fn (object $row): string => (string) array_values((array) $row)[0])
            ->reject(fn (string $table): bool => in_array(strtolower($table), $excludedTables, true))
            ->values()
            ->all();

        $dependencies = collect($connection->select(
            'SELECT TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'
        ))
            ->groupBy('TABLE_NAME')
            ->map(fn ($rows) => $rows->pluck('REFERENCED_TABLE_NAME')->unique()->values()->all());

        $remaining = array_fill_keys($tables, true);
        $orderedTables = [];

        while ($remaining !== []) {
            // Emit referenced tables first so the schema can be restored safely.
            $ready = array_values(array_filter(array_keys($remaining), fn (string $table): bool => collect($dependencies->get($table, []))->every(fn (string $dependency): bool => ! isset($remaining[$dependency]))));
            if ($ready === []) {
                $ready = array_keys($remaining);
            }

            foreach ($ready as $table) {
                $orderedTables[] = $table;
                unset($remaining[$table]);
            }
        }

        $audit->record(
            'database.backup_downloaded',
            $request->user(),
            null,
            ['table_count' => count($orderedTables), 'format' => 'sql'],
            $request->user(),
            $request,
        );

        return response()->streamDownload(function () use ($connection, $orderedTables): void {
            set_time_limit(0);
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka aliran cadangan database.');
            }

            fwrite($output, "-- Cadangan data operasional SampahKita\n-- Dibuat: ".now()->toIso8601String()."\n-- Pulihkan ke database MySQL kosong.\n-- Sesi, cache, antrean pekerjaan, dan token reset kata sandi tidak disertakan.\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($orderedTables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $schemaRow = (array) $connection->selectOne("SHOW CREATE TABLE {$quotedTable}");
                $createSql = (string) end($schemaRow);
                $createSql = preg_replace('/^CREATE TABLE /i', 'CREATE TABLE IF NOT EXISTS ', $createSql, 1) ?? $createSql;
                fwrite($output, $createSql.";\n\n");
            }

            $pdo = $connection->getPdo();
            $columns = $connection->getSchemaBuilder();

            foreach ($orderedTables as $table) {
                $quotedTable = $this->quoteIdentifier($table);
                $columnNames = $columns->getColumnListing($table);
                if ($columnNames === []) {
                    continue;
                }

                $quotedColumns = implode(', ', array_map($this->quoteIdentifier(...), $columnNames));
                foreach ($connection->cursor("SELECT * FROM {$quotedTable}") as $row) {
                    $values = array_map(function ($value) use ($pdo): string {
                        if ($value === null) {
                            return 'NULL';
                        }

                        $quoted = $pdo->quote((string) $value);
                        if ($quoted === false) {
                            throw new \RuntimeException('Nilai database tidak dapat dikodekan ke file cadangan.');
                        }

                        return $quoted;
                    }, array_values((array) $row));

                    fwrite($output, "INSERT INTO {$quotedTable} ({$quotedColumns}) VALUES (".implode(', ', $values).");\n");
                }
                fwrite($output, "\n");
            }

            fwrite($output, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($output);
        }, 'cadangan-sampahkita-'.now()->format('Ymd-His').'.sql', [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
}
