<?php

declare(strict_types=1);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\LocalUser;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class AccountListTest extends UiHostTestCase
{
    public function test_list_filters_and_links_to_explicitly_deleted_details(): void
    {
        $this->inHost(function (Application $app): void {
            $visible = AccountsUiFixture::install($app, UserPermissions::USER_READ);
            $visible->forceFill(['password' => 'private-hash'])->saveOrFail();
            $archived = (new LocalUser)->forceFill(['name' => 'Archived']);
            $archived->saveOrFail();
            $archived->delete();
            $kernel = $app->make(Kernel::class);
            $page = $kernel->handle(Request::create('/admin/users?q=member&sort=name'));
            self::assertSame(200, $page->getStatusCode());
            self::assertStringContainsString('Fixture account', $page->getContent());
            self::assertStringNotContainsString('Archived', $page->getContent());
            self::assertStringNotContainsString('private-hash', $page->getContent());
            $deleted = $kernel->handle(Request::create('/admin/users?status=deleted'));
            self::assertStringContainsString('Archived', $deleted->getContent());
            self::assertStringContainsString('deleted=1', $deleted->getContent());
            self::assertSame(200, $kernel->handle(Request::create('/admin/users/'.$archived->id.'?deleted=1'))->getStatusCode());
            self::assertSame(422, $kernel->handle(Request::create('/admin/users?sort=password'))->getStatusCode());
            self::assertSame(422, $kernel->handle(Request::create('/admin/users?created_from=2026-02-31'))->getStatusCode());
        });
    }
}
