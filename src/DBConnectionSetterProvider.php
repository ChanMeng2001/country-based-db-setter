<?php

namespace Karu\DBConnectionSetter;

use Illuminate\Queue\Console\RetryCommand;
use Illuminate\Queue\Console\WorkCommand;
use Illuminate\Support\ServiceProvider;
use Karu\DBConnectionSetter\Console\ClearCache;
use Karu\DBConnectionSetter\Console\CustomMigration;
use Karu\DBConnectionSetter\Console\CustomQueueRetry;
use Karu\DBConnectionSetter\Console\CustomQueueWork;
use Karu\DBConnectionSetter\Console\CustomSeed;
use Karu\DBConnectionSetter\Console\PermisionAssignRole;
use Karu\DBConnectionSetter\Console\PermisionAssignRoleAll;
use Karu\DBConnectionSetter\Console\PermisionCreate;
use Karu\DBConnectionSetter\Console\PermisionCreateDefaultRole;
use Karu\DBConnectionSetter\Console\PermisionCreateRole;
use Karu\DBConnectionSetter\Queue\DBConnector;
use Karu\DBConnectionSetter\Queue\DBQueueServiceProvider;
use Karu\DBConnectionSetter\Support\Framework;

class DBConnectionSetterProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(
            'command.migrate-all',
            function ($app) {
                return CustomMigration::make();
            }
        );

        $this->app->singleton(
            'command.db.seed-all',
            function ($app) {
                return CustomSeed::make();
            }
        );

        $this->registerQueueWorkCommand();
        $this->registerQueueRetryCommand();
        $this->registerQueueManager();

        $this->commands(
            'command.migrate-all',
            'command.db.seed-all',
            'command.db.connection-clear'
        );
        $this->app->singleton(
            'command.db.connection-clear',
            function ($app) {
                return new ClearCache();
            }
        );


        if( config('dbsetter.spatie_permission') ){


            $this->app->singleton(
                'command.permission:create-default-role',
                function ($app) {
                    return new PermisionCreateDefaultRole();
                }
            );
            $this->app->singleton(
                'command.permission:create-role',
                function ($app) {
                    return new PermisionCreateRole();
                }
            );
            $this->app->singleton(
                'command.permission:create-permission',
                function ($app) {
                    return new PermisionCreate();
                }
            );
            $this->app->singleton(
                'command.permission:assign-role',
                function ($app) {
                    return new PermisionAssignRole();
                }
            );
            $this->app->singleton(
                'command.permission:assign-role-all',
                function ($app) {
                    return new PermisionAssignRoleAll();
                }
            );

            $this->commands(
                'command.permission:create-default-role',
                'command.permission:create-role',
                'command.permission:create-permission',
                'command.permission:assign-role',
                'command.permission:assign-role-all'
            );
        }

    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        if (Framework::isLumen()) {
            require_once 'laravel_helper.php';
        }

        $this->publishes([
            __DIR__ . '/config/country.php' => config_path('country.php'),
        ]);

        $this->publishes([
            __DIR__ . '/config/dbsetter.php' => config_path('dbsetter.php'),
        ]);



        config(['connections.default-mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null
        ]]);

        config(['connections.default-mongo' => [
            'driver' => env('DB_CONNECTION_MONGODB'),
            'host' => env('DB_HOST_MONGODB', '127.0.0.1'),
            'port' => env('DB_PORT_MONGODB', '27017'),
            'database' => env('DB_DATABASE_MONGODB'),
            'username' => env('DB_USERNAME_MONGODB'),
            'password' => env('DB_PASSWORD_MONGODB'),
            'driver_options' => [
                'database' => env('DB_AUTHENTICATION_DATABASE_MONGODB', 'admin'), // required with Mongo 3+
            ],
        ]]);
    }

    /**
     * Lumen / older Laravel: string key "command.queue.work".
     * Laravel 11+: resolve WorkCommand by class name.
     *
     * WorkCommand is a deferred ConsoleSupportServiceProvider service.
     * A plain singleton() bind gets overwritten when that provider loads on
     * first make(). Use extend() so CustomQueueWork still wins after resolve.
     */
    protected function registerQueueWorkCommand()
    {
        $factory = function ($app) {
            return new CustomQueueWork($app['queue.worker'], $app['cache.store']);
        };

        if (Framework::isLumen() || ! Framework::usesClassBasedQueueCommands()) {
            $this->app->extend('command.queue.work', function () use ($factory) {
                return $factory($this->app);
            });

            return;
        }

        $this->app->extend(WorkCommand::class, function ($command, $app) use ($factory) {
            if ($command instanceof CustomQueueWork) {
                return $command;
            }

            return $factory($app);
        });

        if ($this->app->bound('command.queue.work')) {
            $this->app->extend('command.queue.work', function () use ($factory) {
                return $factory($this->app);
            });
        }
    }

    /**
     * Same Lumen string vs Laravel class split as queue:work.
     * RetryCommand itself does not take worker/cache; keep the existing
     * CustomQueueRetry constructor for Lumen string extend compatibility.
     */
    protected function registerQueueRetryCommand()
    {
        if (Framework::isLumen() || ! Framework::usesClassBasedQueueCommands()) {
            $this->app->extend('command.queue.retry', function () {
                return new CustomQueueRetry(app('queue.worker'), app('cache.store'));
            });

            return;
        }

        $this->app->extend(RetryCommand::class, function ($command, $app) {
            if ($command instanceof CustomQueueRetry) {
                return $command;
            }

            return new CustomQueueRetry;
        });

        if ($this->app->bound('command.queue.retry')) {
            $this->app->extend('command.queue.retry', function () {
                return new CustomQueueRetry;
            });
        }
    }

    /**
     * Lumen replaces the queue component via loadComponent.
     * Laravel keeps the framework QueueManager and only swaps the database connector.
     */
    protected function registerQueueManager()
    {
        if (Framework::isLumen()) {
            $this->app->singleton('queue', function () {
                return $this->app->loadComponent('queue', DBQueueServiceProvider::class, 'queue');
            });

            return;
        }

        $this->callAfterResolving('queue', function ($manager) {
            $manager->addConnector('database', function () {
                return new DBConnector($this->app['db']);
            });
        });
    }
}

