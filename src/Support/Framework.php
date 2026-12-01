<?php

namespace Karu\DBConnectionSetter\Support;

use Composer\InstalledVersions;

class Framework
{
    /**
     * Raw application version string (e.g. "13.0.0" or "Lumen (10.0.0)").
     */
    public static function version(): string
    {
        return (string) app()->version();
    }

    public static function isLumen(): bool
    {
        return strpos(static::version(), 'Lumen') !== false;
    }

    /**
     * Detect the Illuminate / Laravel major version.
     *
     * Prefers Composer metadata for illuminate/support so Lumen apps
     * still report the underlying framework major correctly.
     */
    public static function major(): int
    {
        if (class_exists(InstalledVersions::class)) {
            try {
                $installed = InstalledVersions::getVersion('illuminate/support');

                if (is_string($installed) && $installed !== '') {
                    return (int) explode('.', ltrim($installed, 'v'))[0];
                }
            } catch (\Throwable $e) {
                // Fall through to app()->version() parsing.
            }
        }

        if (preg_match('/(\d+)\./', static::version(), $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    public static function isAtLeast(int $major): bool
    {
        return static::major() >= $major;
    }

    /**
     * Laravel 13+ MigrateCommand adds options (--graceful, etc.) that
     * parent::handle() reads. Inherit the parent signature instead of
     * hardcoding a frozen $signature.
     */
    public static function usesModernMigrateCommand(): bool
    {
        return static::isAtLeast(13);
    }

    /**
     * Newer SeedCommand builds options from $signature; getOptions()
     * overrides are unreliable on Laravel 11+.
     */
    public static function usesModernSeedCommand(): bool
    {
        return static::isAtLeast(11);
    }

    /**
     * Laravel 11+ resolves Artisan queue commands by class name
     * (e.g. WorkCommand::class). Lumen / older Laravel still use
     * string bindings like "command.queue.work".
     */
    public static function usesClassBasedQueueCommands(): bool
    {
        return ! static::isLumen() && static::isAtLeast(11);
    }
}
