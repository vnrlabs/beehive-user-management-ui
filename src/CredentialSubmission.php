<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use LogicException;

final readonly class CredentialSubmission
{
    public function __construct(private Repository $cache, private Config $config) {}

    public function issue(Request $request, string $operation, string $subject = ''): string
    {
        $token = bin2hex(random_bytes(24)).'.'.now()->addMinutes(15)->getTimestamp();

        return $token.'.'.$this->signature($request, $operation, $subject, $token);
    }

    public function claim(Request $request, string $operation, string $subject = ''): bool
    {
        $value = $request->request->get('submission');
        if (! is_string($value) || ! preg_match('/\A([a-f0-9]{48}\.(\d{10,11}))\.([a-f0-9]{64})\z/', $value, $match)) {
            return false;
        }

        $expiry = (int) $match[2];
        if ($expiry <= now()->getTimestamp() || ! hash_equals($this->signature($request, $operation, $subject, $match[1]), $match[3])) {
            return false;
        }

        return $this->cache->add('user-management-ui:submission:'.hash('sha256', $value), true, $expiry - now()->getTimestamp() + 5);
    }

    private function signature(Request $request, string $operation, string $subject, string $token): string
    {
        $key = $this->config->get('app.key');
        if (! is_string($key) || $key === '') {
            throw new LogicException('user-management-ui::users.secret_configuration');
        }

        $context = json_encode([$request->session()->getId(), (string) $request->user()->getAuthIdentifier(), $operation, $subject, $token], JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $context, $key);
    }
}
