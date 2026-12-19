<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\View\Component;
use PHPUnit\Framework\TestCase;

abstract class UiHostTestCase extends TestCase
{
    protected function inHost(Closure $test, ?Closure $configure = null): void
    {
        Component::flushCache();
        Component::forgetFactory();
        $app = Application::configure(getcwd())->withMiddleware()->withExceptions()->create();
        $app->beforeBootstrapping(BootProviders::class, static function (Application $app) use ($configure): void {
            $app['config']->set([
                'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
                'app.url' => 'http://localhost',
                'session.driver' => 'array',
                'cache.default' => 'array',
                'view.compiled' => sys_get_temp_dir(),
            ]);
            $configure?->__invoke($app);
        });
        try {
            $app->make(Kernel::class)->bootstrap();
            $test($app);
        } finally {
            restore_exception_handler();
            restore_error_handler();
        }
    }
}
