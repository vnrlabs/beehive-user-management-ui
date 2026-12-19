<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\UserManagement\UserFilters;

final class AccountFilters
{
    public static function fromRequest(Request $request): UserFilters
    {
        $status = $request->query('status', '');
        if (! in_array($status, ['', 'active', 'inactive', 'deleted'], true)) {
            throw new InvalidArgumentException('user-management-ui::users.invalid_filters');
        }

        return new UserFilters(
            id: self::text($request, 'id'),
            search: self::text($request, 'q'),
            active: match ($status) {
                'active' => true,
                'inactive' => false,
                default => null,
            },
            emailVerified: self::verification($request, 'email_verified'),
            mobileVerified: self::verification($request, 'mobile_verified'),
            createdFrom: self::date($request, 'created_from'),
            createdThrough: self::date($request, 'created_through')?->setTime(23, 59, 59),
            deleted: $status === 'deleted',
            sort: self::text($request, 'sort') ?? 'created_at',
            direction: self::text($request, 'direction') ?? 'desc',
            perPage: config('user-management-ui.listing.per_page', 25),
            page: filter_var($request->query('page', '1'), FILTER_VALIDATE_INT) ?: 0,
        );
    }

    private static function text(Request $request, string $key): ?string
    {
        $value = $request->query($key, '');
        if (! is_string($value) || mb_strlen($value) > 255) {
            throw new InvalidArgumentException('user-management-ui::users.invalid_filters');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function verification(Request $request, string $key): ?bool
    {
        return match (self::text($request, $key)) {
            null => null,
            'yes' => true,
            'no' => false,
            default => throw new InvalidArgumentException('user-management-ui::users.invalid_filters'),
        };
    }

    private static function date(Request $request, string $key): ?DateTimeImmutable
    {
        $value = self::text($request, $key);
        if ($value === null) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('user-management-ui::users.invalid_filters');
        }

        return $date;
    }
}
