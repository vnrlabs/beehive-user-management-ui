<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

final class BrowserRoutes
{
    public static function middleware(): array
    {
        return ['web', 'auth', ...config('user-management-ui.middleware', [])];
    }
}
