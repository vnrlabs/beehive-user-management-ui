<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Http\Response;
use VnrLabs\Beehive\UserManagement\TemporaryPasswordResult;

final class CredentialResponse
{
    public function show(TemporaryPasswordResult $result, string $returnRoute): Response
    {
        $password = $result->takeGeneratedPassword();
        if ($password === null) {
            return $this->unavailable($returnRoute);
        }

        return response()->view('user-management-ui::credential-result', compact('password', 'returnRoute'), 200, $this->headers());
    }

    public function unavailable(string $returnRoute): Response
    {
        return response()->view('user-management-ui::credential-result', ['password' => null, 'returnRoute' => $returnRoute], 409, $this->headers());
    }

    private function headers(): array
    {
        return ['Cache-Control' => 'no-store, private, max-age=0', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow'];
    }
}
