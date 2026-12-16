<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Signature('db:use {database : mysql (on this computer) or supabase}')]
#[Description('Switch this computer between local MySQL and Supabase')]
class UseDatabase extends Command
{
    private const CONNECTIONS = ['mysql' => 'mysql_local', 'supabase' => 'pgsql'];

    public function handle(): int
    {
        if ($this->laravel->isProduction()) {
            $this->components->error('This command is only for your own computer.');

            return self::FAILURE;
        }

        $database = (string) $this->argument('database');
        $connection = self::CONNECTIONS[$database] ?? null;

        if ($connection === null) {
            $this->components->error('Choose mysql or supabase.');

            return self::FAILURE;
        }

        // .env changes last, so after an error the shop still uses the old database.
        try {
            if ($database === 'mysql') {
                $this->prepareMysql($connection);
            } else {
                DB::connection($connection)->getPdo();
            }
        } catch (Throwable $exception) {
            $this->components->error("Could not use {$database}: {$exception->getMessage()}");
            $this->components->info($database === 'mysql'
                ? 'Is MySQL started? Start WampServer and wait until its icon is green, and compare the port with LOCAL_MYSQL_PORT in .env.'
                : 'Check the internet connection and the DB_ settings in .env.');

            return self::FAILURE;
        }

        if (! $this->saveConnection($connection)) {
            $this->components->error('There is no DB_CONNECTION line in .env.');

            return self::FAILURE;
        }

        $this->callSilently('config:clear');
        $this->components->info("The shop now uses {$database}.");

        return self::SUCCESS;
    }

    private function prepareMysql(string $connection): void
    {
        $name = (string) config("database.connections.{$connection}.database");

        // The database may not exist yet, so connect without choosing one.
        config(['database.connections.mysql_server' => [
            ...(array) config("database.connections.{$connection}"),
            'database' => '',
        ]]);
        Schema::connection('mysql_server')->getConnection()->statement(
            'create database if not exists `'.str_replace('`', '``', $name).'` character set utf8mb4 collate utf8mb4_unicode_ci',
        );

        $this->call('migrate', ['--database' => $connection, '--force' => true]);

        if (Category::on($connection)->doesntExist()) {
            $this->call('db:seed', ['--database' => $connection, '--force' => true]);
        }
    }

    private function saveConnection(string $connection): bool
    {
        $path = $this->laravel->environmentFilePath();
        $old = File::get($path);
        $new = preg_replace('/^DB_CONNECTION=.*$/m', "DB_CONNECTION={$connection}", $old, -1, $count);

        if ($new === null || $count === 0) {
            return false;
        }

        if ($new !== $old) {
            File::put($path, $new);

            // The same user number is another person in the other database, so log everyone out.
            if (config('session.driver') === 'file') {
                File::delete(File::files((string) config('session.files')));
            }
        }

        return true;
    }
}
