<?php

declare(strict_types=1);

return [
    'prefix' => 'admin/users',
    'middleware' => [],
    'support' => ['email' => null, 'route' => null, 'logout_route' => 'logout'],
    'restrictions' => [
        'routes' => [
            'account.inactive' => 'user-management-ui.restricted.inactive',
            'password.change-required' => 'user-management-ui.password.change',
            'password.temporary-expired' => 'user-management-ui.restricted.expired',
        ],
    ],
    'redirects' => ['after_password_change' => 'ui-shell.admin.dashboard'],
    'listing' => [
        'per_page' => 25,
        'columns' => ['id' => false, 'name' => true, 'username' => true, 'email' => true, 'mobile' => false,
            'email_verified' => true, 'mobile_verified' => false, 'status' => true,
            'must_change_password' => false, 'created_at' => true, 'updated_at' => false],
    ],
    'identifiers' => [
        'enabled' => ['email', 'username'],
        'required' => ['email'],
        'alternatives' => [],
    ],
];
