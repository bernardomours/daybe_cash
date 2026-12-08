<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

#[Signature('app:export-mysql-dump {path : Arquivo .sql que será criado}')]
#[Description('Gera um arquivo SQL para MySQL com as tabelas e os dados do banco local')]
class ExportMysqlDump extends Command
{
    /**
     * Tables that only hold temporary data from this computer.
     */
    private const TEMPORARY_TABLES = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function handle(Migrator $migrator): int
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('A exportação parte do banco local em SQLite.');

            return self::FAILURE;
        }

        $inserts = [];
        $counts = [];

        foreach (DB::connection()->getSchemaBuilder()->getTableListing(schemaQualified: false) as $table) {
            if (in_array($table, self::TEMPORARY_TABLES, true)) {
                continue;
            }

            $rows = DB::table($table)->get();
            $counts[] = [$table, $rows->count()];

            foreach ($rows as $row) {
                $inserts[] = $this->insertStatement($table, (array) $row);
            }
        }

        $lines = [
            '-- Importe em um banco MySQL vazio.',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
            ...array_map(fn (string $query): string => $query.';', $this->mysqlSchema($migrator)),
            '',
            ...$inserts,
            '',
            'SET FOREIGN_KEY_CHECKS=1;',
        ];

        File::put($this->argument('path'), implode("\n", $lines)."\n");

        $this->table(['Tabela', 'Registros'], $counts);

        return self::SUCCESS;
    }

    /**
     * Run the migrations against the MySQL grammar without connecting to a server.
     *
     * @return list<string>
     */
    private function mysqlSchema(Migrator $migrator): array
    {
        $localConnection = DB::getDefaultConnection();

        config(['database.connections.mysql_dump' => ['driver' => 'mysql', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']]);
        DB::extend('mysql_dump', fn (array $config): MySqlConnection => $this->offlineMysql($config));
        DB::setDefaultConnection('mysql_dump');

        try {
            $queries = DB::connection()->pretend(function () use ($migrator): void {
                $repository = new DatabaseMigrationRepository(app('db'), 'migrations');
                $repository->setSource('mysql_dump');
                $repository->createRepository();

                foreach ($migrator->getMigrationFiles(database_path('migrations')) as $file) {
                    (require $file)->up();
                }
            });
        } finally {
            DB::setDefaultConnection($localConnection);
            DB::purge('mysql_dump');
        }

        return array_column($queries, 'query');
    }

    /**
     * The schema grammar asks for the server version, and there is no server here.
     *
     * @param  array<string, string>  $config
     */
    private function offlineMysql(array $config): MySqlConnection
    {
        return new class(fn () => null, '', '', $config) extends MySqlConnection
        {
            public function getServerVersion(): string
            {
                return '8.0.0';
            }

            public function isMaria(): bool
            {
                return false;
            }
        };
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function insertStatement(string $table, array $row): string
    {
        if ($table === 'users') {
            $row['remember_token'] = null;
        }

        $columns = implode(', ', array_map(fn (string $column): string => "`{$column}`", array_keys($row)));
        $values = implode(', ', array_map($this->literal(...), array_values($row)));

        return "INSERT INTO `{$table}` ({$columns}) VALUES ({$values});";
    }

    private function literal(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_int($value), is_float($value) => (string) $value,
            default => "'".strtr((string) $value, ['\\' => '\\\\', "'" => "\\'", "\0" => '\\0', "\n" => '\\n', "\r" => '\\r', "\x1a" => '\\Z'])."'",
        };
    }
}
