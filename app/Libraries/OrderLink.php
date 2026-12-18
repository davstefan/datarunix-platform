<?php

namespace App\Libraries;

/**
 * The personal link of a license to its order page (Frontend\BackupBotOrder), sent in the expiry / trial e-mails.
 * "<license id>.<expires (unix)>.<hmac>": nothing in it can be guessed or changed, and it stops working after
 the billing setting order_link_days (Config\Custom). Whoever holds it can only ask a proforma for that one license.
 */
class OrderLink
{
    public static function token(int $licenseId, ?int $expires = null): string
    {
        $expires = $expires ?? time() + (int)\App\Models\Admin\Billing_model::setting('order_link_days', 45) * 86400;
        return $licenseId . '.' . $expires . '.' . self::sign($licenseId, $expires);
    }

    public static function url(int $licenseId, string $lang = 'ro'): string
    {
        return site_url(($lang === 'en' ? 'en/' : '') . 'backupbot-order/' . self::token($licenseId));
    }

    /** The license id of a valid, unexpired token; null otherwise */
    public static function licenseId(string $token, ?int $now = null): ?int
    {
        if (!preg_match('/^(\d{1,10})\.(\d{10})\.([0-9a-f]{40})$/', $token, $m)) {
            return null;
        }
        if (!hash_equals(self::sign((int)$m[1], (int)$m[2]), $m[3]) || (int)$m[2] < ($now ?? time())) {
            return null;
        }
        return (int)$m[1];
    }

    private static function sign(int $licenseId, int $expires): string
    {
        helper('general');
        $key = (string)get_setting('app_encrypt_key');
        if ($key === '') {
            throw new \RuntimeException('app_encrypt_key is not set');
        }
        return substr(hash_hmac('sha256', 'backupbot-order.' . $licenseId . '.' . $expires, $key), 0, 40);
    }
}
