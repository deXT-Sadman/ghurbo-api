<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->warmPhpSessionHandlers();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Pre-load Laravel's session handlers while muting a PHP 8.6 warning.
     *
     * PHP 8.6 emits an E_WARNING at class-declaration time when a class
     * implementing SessionHandlerInterface does not yet define the PHP 9
     * `create_sid()` / `validateId()` methods. Laravel 12's handlers trigger
     * this, and Laravel escalates warnings to exceptions. The session store is
     * resolved by Laravel's own response pipeline (ResponseFactory ->
     * Redirector -> session.store), so this warning would otherwise 500 any
     * request that builds a response. Declaring the classes once here (with the
     * warning muted) means PHP never warns about them again.
     */
    private function warmPhpSessionHandlers(): void
    {
        $handlers = [
            \Illuminate\Session\FileSessionHandler::class,
            \Illuminate\Session\DatabaseSessionHandler::class,
            \Illuminate\Session\ArraySessionHandler::class,
            \Illuminate\Session\CookieSessionHandler::class,
            \Illuminate\Session\NullSessionHandler::class,
            \Illuminate\Session\CacheBasedSessionHandler::class,
        ];

        set_error_handler(static fn (): bool => true, E_WARNING);

        try {
            foreach ($handlers as $handler) {
                class_exists($handler);
            }
        } finally {
            restore_error_handler();
        }
    }
}
