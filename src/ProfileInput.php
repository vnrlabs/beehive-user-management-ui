<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Validation\ValidationException;
use VnrLabs\Beehive\UserManagement\UserData;

final readonly class ProfileInput
{
    public function __construct(private Identifiers $identifiers) {}

    /** @return array<string, ?string> */
    public function fields(array $data, ?UserData $existing = null): array
    {
        $settings = $this->identifiers->configuration();
        $fields = [];
        $result = [];
        $errors = [];
        foreach (['name', 'username', 'email', 'mobile'] as $field) {
            if ($field !== 'name' && ! in_array($field, $settings['enabled'], true)) {
                if (array_key_exists($field, $data)) {
                    $errors[$field] = __('user-management-ui::users.disabled_identifier');
                }

                continue;
            }
            $result[$field] = $existing?->$field;
            if (array_key_exists($field, $data)) {
                $value = $data[$field];
                if ($value !== null && (! is_string($value) || mb_strlen($value) > 255)) {
                    $errors[$field] = __('user-management-ui::users.invalid_field');

                    continue;
                }
                $result[$field] = $fields[$field] = $value !== null && trim($value) !== '' ? trim($value) : null;
            }
        }
        foreach (['name', ...$settings['required']] as $required) {
            if ($result[$required] === null) {
                $errors[$required] = __('user-management-ui::users.required_field');
            }
        }
        foreach ($settings['alternatives'] as $group) {
            if (array_filter(array_intersect_key($result, array_flip($group))) === []) {
                $errors[$group[0]] = __('user-management-ui::users.alternative_required');
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $fields;
    }

    public static function old(array $data): array
    {
        return array_filter(array_intersect_key($data, array_flip(['name', 'email', 'username', 'mobile', 'active', 'credential_mode'])), 'is_string');
    }
}
