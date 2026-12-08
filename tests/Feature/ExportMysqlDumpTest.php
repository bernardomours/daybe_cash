<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExportMysqlDumpTest extends TestCase
{
    use RefreshDatabase;

    public function test_dump_has_mysql_tables_and_the_local_data(): void
    {
        Transaction::factory()->create(['description' => "Caixa d'água \\ obra"]);
        User::query()->update(['remember_token' => 'token-do-computador']);
        DB::table('sessions')->insert(['id' => 'sessao-local', 'payload' => '', 'last_activity' => 0]);

        $sql = $this->export();

        $this->assertStringContainsString('create table `transactions`', $sql);
        $this->assertStringContainsString('create table `migrations`', $sql);
        $this->assertStringContainsString("'Caixa d\\'água \\\\ obra'", $sql);
        $this->assertStringContainsString('INSERT INTO `migrations`', $sql);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS=0;', $sql);
        $this->assertStringNotContainsString('token-do-computador', $sql);
        $this->assertStringNotContainsString('sessao-local', $sql);
        $this->assertSame('sqlite', DB::getDefaultConnection());
    }

    private function export(): string
    {
        $path = storage_path('framework/testing/dump.sql');
        File::ensureDirectoryExists(dirname($path));

        $this->artisan('app:export-mysql-dump', ['path' => $path])->assertSuccessful();

        $sql = File::get($path);
        File::delete($path);

        return $sql;
    }
}
