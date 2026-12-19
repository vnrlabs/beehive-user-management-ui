<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UiShell\Navigation\NavigationItem;
use VnrLabs\Beehive\UserManagement\UserPermissions;

final class UserNavigation implements NavigationContributor
{
    public function items(): iterable
    {
        yield new NavigationItem('user-management-ui.users', 'vnrlabs/user-management-ui', 'admin', 'platform', 'user-management-ui::users.users', parent: 'ui-shell.administration', route: 'user-management-ui.users.index', priority: 10, ability: UserPermissions::USER_READ);
        yield new NavigationItem('user-management-ui.password', 'vnrlabs/user-management-ui', 'admin', 'my-account', 'user-management-ui::users.change_password', route: 'user-management-ui.password.change', ability: UserPermissions::PASSWORD_CHANGE);
    }
}
