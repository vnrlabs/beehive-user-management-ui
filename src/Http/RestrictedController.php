<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;

final class RestrictedController extends Controller
{
    public function inactive(Request $request): Response
    {
        return $this->screen($request, 'account.inactive');
    }

    public function expired(Request $request): Response
    {
        return $this->screen($request, 'password.temporary-expired');
    }

    private function screen(Request $request, string $reason): Response
    {
        $authenticated = $request->user() !== null;
        $restriction = $authenticated && $request->session()->get('user-management-ui.restriction') === $reason ? $reason : null;

        return response()->view('user-management-ui::restricted', compact('restriction', 'authenticated'), 403, ['Cache-Control' => 'no-store']);
    }
}
