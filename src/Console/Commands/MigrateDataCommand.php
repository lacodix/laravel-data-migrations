<?php

/**
 * @author      José Lorente <jose.lorente.martin@gmail.com>
 * @license     The MIT License (MIT)
 * @copyright   José Lorente
 * @version     1.0
 */

namespace Lacodix\LaravelDataMigrations\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Contracts\Console\Isolatable;
use Illuminate\Database\Migrations\Migrator;
use Lacodix\LaravelDataMigrations\Console\Traits\DataMigrationCommandTrait;
use Throwable;

/**
 * MigrateDataCommand class.
 *
 * Deliberately standalone instead of extending Laravel's MigrateCommand: that handler reads
 * schema options by name (--schema-only, --schema-path, --seeder, ...) and gains new ones between
 * framework releases, which a data migration signature cannot keep in sync. Data migrations have
 * no schema state, so this command owns its handler and offers only the options that apply to them.
 *
 * @author José Lorente <jose.lorente.martin@gmail.com>
 */
class MigrateDataCommand extends Command implements Isolatable
{

    use ConfirmableTrait;
    use DataMigrationCommandTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate-data {--database= : The database connection to use.}
                {--force : Force the operation to run when in production}
                {--path=* : The path(s) to the migrations files to be executed}
                {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                {--pretend : Dump the SQL queries that would be run}
                {--step : Force the migrations to be run so they can be rolled back individually}
                {--graceful : Return a successful exit code even if an error occurs}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the data migrations';

    /**
     * The migrator instance.
     *
     * @var Migrator
     */
    protected $migrator;

    /**
     * Create a new data migration command instance.
     *
     * @param Migrator $migrator
     */
    public function __construct(Migrator $migrator)
    {
        parent::__construct();

        $this->migrator = $migrator;
    }

    /**
     * Execute the console command.
     *
     * @return int
     *
     * @throws Throwable
     */
    public function handle()
    {
        if (!$this->confirmToProceed()) {
            return self::FAILURE;
        }

        try {
            $this->runMigrations();
        } catch (Throwable $e) {
            if ($this->option('graceful')) {
                $this->components->warn($e->getMessage());

                return self::SUCCESS;
            }

            throw $e;
        }

        return self::SUCCESS;
    }

    /**
     * Run the pending data migrations.
     *
     * @return void
     */
    protected function runMigrations()
    {
        $this->migrator->usingConnection($this->option('database'), function () {
            $this->prepareDatabase();

            $this->migrator->setOutput($this->output)
                ->run($this->getMigrationPaths(), [
                    'pretend' => $this->option('pretend'),
                    'step' => $this->option('step'),
                ]);
        });
    }

    /**
     * Prepare the data migration database for running.
     *
     * @return void
     */
    protected function prepareDatabase()
    {
        if (!$this->migrator->repositoryExists()) {
            $this->call(
                'migrate-data:install',
                ['--database' => $this->option('database')]
            );
        }
    }

    /**
     * Get all of the data migration paths to run.
     *
     * @return string[]
     */
    protected function getMigrationPaths()
    {
        if ($paths = $this->option('path')) {
            return array_map(function ($path) {
                return $this->option('realpath') ? $path : $this->laravel->basePath() . '/' . $path;
            }, $paths);
        }

        return array_merge($this->migrator->paths(), [$this->getMigrationPath()]);
    }

}
