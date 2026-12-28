<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

/**
 * Central, typed registry of every configurable gym setting. The registry is
 * the single source of truth for keys, types, defaults and validation.
 */
final class SettingsRegistry
{
    public const TYPE_STRING = 'string';

    public const TYPE_INT = 'int';

    public const TYPE_FLOAT = 'float';

    public const TYPE_BOOL = 'bool';

    /**
     * Groups whose values are credentials and must only be exposed to admins.
     *
     * @var array<int, string>
     */
    public const SENSITIVE_GROUPS = ['sms', 'email'];

    /**
     * @return array<string, array{type: string, default: mixed, group: string, label: string, validation: array<int, string>, sensitive?: bool}>
     */
    public static function definitions(): array
    {
        return [
            'gym.name' => ['type' => self::TYPE_STRING, 'default' => 'Colosseum Gym', 'group' => 'gym', 'label' => 'Gym name', 'validation' => ['required', 'string', 'max:120']],
            'gym.address' => ['type' => self::TYPE_STRING, 'default' => 'Μεσογείων 226, Τ.Κ. 15561, Χολαργός, Αθήνα', 'group' => 'gym', 'label' => 'Address', 'validation' => ['nullable', 'string', 'max:255']],
            'gym.phone' => ['type' => self::TYPE_STRING, 'default' => '210 6536082', 'group' => 'gym', 'label' => 'Phone', 'validation' => ['nullable', 'string', 'max:40']],
            'gym.email' => ['type' => self::TYPE_STRING, 'default' => 'info@colosseumgym.gr', 'group' => 'gym', 'label' => 'Email', 'validation' => ['nullable', 'email', 'max:255']],

            'finance.currency' => ['type' => self::TYPE_STRING, 'default' => 'EUR', 'group' => 'finance', 'label' => 'Currency', 'validation' => ['required', 'string', 'size:3']],
            'finance.vat_rate' => ['type' => self::TYPE_FLOAT, 'default' => 24.0, 'group' => 'finance', 'label' => 'Default VAT rate (%)', 'validation' => ['required', 'numeric', 'min:0', 'max:100']],
            'finance.invoice_due_days' => ['type' => self::TYPE_INT, 'default' => 14, 'group' => 'finance', 'label' => 'Invoice due days', 'validation' => ['required', 'integer', 'min:0', 'max:120']],

            'memberships.allow_overlap' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'memberships', 'label' => 'Allow overlapping memberships', 'validation' => ['boolean']],
            'memberships.expiring_soon_enabled' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'memberships', 'label' => 'Mark memberships as expiring soon', 'validation' => ['boolean']],
            'memberships.expiring_soon_days' => ['type' => self::TYPE_INT, 'default' => 14, 'group' => 'memberships', 'label' => 'Expiring-soon window (days)', 'validation' => ['required', 'integer', 'min:1', 'max:60']],

            'attendance.grace_period_enabled' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'attendance', 'label' => 'Allow entry after expiry', 'validation' => ['boolean']],
            'attendance.grace_period_days' => ['type' => self::TYPE_INT, 'default' => 3, 'group' => 'attendance', 'label' => 'Entry grace after expiry (days)', 'validation' => ['required', 'integer', 'min:0', 'max:30']],
            'attendance.capacity_limit_enabled' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'attendance', 'label' => 'Limit people inside the gym', 'validation' => ['boolean']],
            'attendance.max_concurrent_visits' => ['type' => self::TYPE_INT, 'default' => 100, 'group' => 'attendance', 'label' => 'Max concurrent visits', 'validation' => ['required', 'integer', 'min:1', 'max:10000']],

            'portal.auth_methods' => ['type' => self::TYPE_STRING, 'default' => 'both', 'group' => 'portal', 'label' => 'Portal sign-in methods', 'validation' => ['required', 'string', 'in:phone,email,both']],
            'portal.phone_otp' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'portal', 'label' => 'Require an SMS code for phone sign-in', 'validation' => ['boolean']],
            'portal.show_debts' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'portal', 'label' => 'Show open debts in the member portal', 'validation' => ['boolean']],

            'classes.cancel_cutoff_enabled' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'classes', 'label' => 'Limit booking cancellation', 'validation' => ['boolean']],
            'classes.cancel_min_hours' => ['type' => self::TYPE_INT, 'default' => 2, 'group' => 'classes', 'label' => 'Booking cancel cutoff (hours)', 'validation' => ['required', 'integer', 'min:0', 'max:48']],
            'classes.require_membership' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'classes', 'label' => 'Require active membership to book', 'validation' => ['boolean']],

            'notifications.sms_enabled' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'notifications', 'label' => 'Send SMS notifications', 'validation' => ['boolean']],
            'notifications.email_enabled' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'notifications', 'label' => 'Send email notifications', 'validation' => ['boolean']],
            'notifications.membership_expiring' => ['type' => self::TYPE_BOOL, 'default' => true, 'group' => 'notifications', 'label' => 'Auto-notify expiring memberships', 'validation' => ['boolean']],
            'notifications.payment_receipt' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'notifications', 'label' => 'Auto-send payment receipts', 'validation' => ['boolean']],
            'notifications.class_reminder' => ['type' => self::TYPE_BOOL, 'default' => false, 'group' => 'notifications', 'label' => 'Auto-send class reminders', 'validation' => ['boolean']],

            'sms.provider' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'sms', 'label' => 'SMS provider', 'validation' => ['nullable', 'string', 'max:60'], 'sensitive' => true],
            'sms.sender' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'sms', 'label' => 'SMS sender name', 'validation' => ['nullable', 'string', 'max:40'], 'sensitive' => true],
            'sms.api_key' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'sms', 'label' => 'SMS API key', 'validation' => ['nullable', 'string', 'max:255'], 'sensitive' => true],
            'sms.api_secret' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'sms', 'label' => 'SMS API secret', 'validation' => ['nullable', 'string', 'max:255'], 'sensitive' => true],

            'email.from_address' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'email', 'label' => 'Sender email address', 'validation' => ['nullable', 'email', 'max:255'], 'sensitive' => true],
            'email.from_name' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'email', 'label' => 'Sender name', 'validation' => ['nullable', 'string', 'max:120'], 'sensitive' => true],
            'email.password' => ['type' => self::TYPE_STRING, 'default' => '', 'group' => 'email', 'label' => 'SMTP password', 'validation' => ['nullable', 'string', 'max:255'], 'sensitive' => true],
        ];
    }

    public static function definition(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    public static function has(string $key): bool
    {
        return isset(self::definitions()[$key]);
    }
}
