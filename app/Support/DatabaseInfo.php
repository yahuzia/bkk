<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DatabaseInfo
{
    public static function sizeBytes(): int
    {
        $driver = config('database.default');
        if ($driver === 'sqlite') {
            $path = config('database.connections.sqlite.database');
            if ($path && $path !== ':memory:' && file_exists($path)) {
                return (int) filesize($path);
            }

            return 0;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            try {
                $dbName = config("database.connections.{$driver}.database");
                $row = DB::selectOne(
                    'SELECT COALESCE(SUM(data_length + index_length), 0) AS bytes FROM information_schema.TABLES WHERE table_schema = ?',
                    [$dbName]
                );

                return (int) ($row->bytes ?? 0);
            } catch (\Throwable) {
                return 0;
            }
        }

        return 0;
    }
}
