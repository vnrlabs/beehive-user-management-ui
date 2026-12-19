<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Contracts\Config\Repository;
use LogicException;

final readonly class Identifiers
{
    public function __construct(private Repository $config) {}

    /** @return array{enabled: list<string>, required: list<string>, alternatives: list<list<string>>} */
    public function configuration(): array
    {
        $settings = $this->config->get('user-management-ui.identifiers');
        $allowed = ['email', 'username', 'mobile'];
        $enabled = $settings['enabled'] ?? null;
        $required = $settings['required'] ?? null;
        $alternatives = $settings['alternatives'] ?? null;
        if (! $this->valid($enabled, $allowed) || ! $this->valid($required, $enabled) || ! is_array($alternatives) || ! array_is_list($alternatives)) {
            throw new LogicException('user-management-ui::users.invalid_identifiers');
        }

        foreach ($alternatives as $group) {
            if (! $this->valid($group, $enabled) || count($group) < 2) {
                throw new LogicException('user-management-ui::users.invalid_identifiers');
            }
        }

        return compact('enabled', 'required', 'alternatives');
    }

    private function valid(mixed $values, array $choices): bool
    {
        if (! is_array($values) || ! array_is_list($values)) {
            return false;
        }

        $seen = [];
        foreach ($values as $value) {
            if (! in_array($value, $choices, true) || isset($seen[$value])) {
                return false;
            }
            $seen[$value] = true;
        }

        return true;
    }
}
