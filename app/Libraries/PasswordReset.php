<?php

namespace App\Libraries;

/**
 * The customer "forgot password" link.
 *
 * The token is encrypted and authenticated (site encrypter) and says what it is for ("reset"), for which customer,
 * when it was made (valid VALID_SECONDS) and a fingerprint of the password at that moment: once the password is
 * changed (by this link or otherwise) every older link stops working, so a link is good for one reset only.
 *
 * Before 2026-11-25 the reset form carried only encrypt_id(customer_id), which never expired and is the same kind
 * of value as the order / invoice / address links (encrypt_id(order id)...): an order link could reset the password
 * of the customer whose id equals the order number.
 */
class PasswordReset
{
    public const VALID_SECONDS = 86400;
    private const PURPOSE = 'customer-password-reset';

    public static function token(int $customerId, ?string $passwordHash, ?int $now = null): string
    {
        return encrypt_ids([
            'purpose'     => self::PURPOSE,
            'customer_id' => $customerId,
            'time'        => $now ?? time(),
            'pw'          => self::fingerprint($passwordHash),
        ]);
    }

    /** The customer the token belongs to (active, not deleted, password unchanged since), or null */
    public static function customer(string $token, ?int $now = null): ?array
    {
        $data = self::decode($token);
        if ($data === null) {
            return null;
        }
        $now = $now ?? time();
        $time = (int)$data['time'];
        if ($time > $now + 60 || $now - $time > self::VALID_SECONDS) {
            return null;
        }
        $customer = db_connect()->table('customers')
            ->where('customer_id', (int)$data['customer_id'])
            ->where('active', 1)
            ->where('record_status_code <>', 'delete')
            ->get()->getRowArray();
        if (!$customer || !hash_equals(self::fingerprint($customer['password'] ?? null), (string)$data['pw'])) {
            return null;
        }
        return $customer;
    }

    /** true when the token is a reset token whose 24 hours are over (for the "link expired" message) */
    public static function expired(string $token, ?int $now = null): bool
    {
        $data = self::decode($token);
        return $data !== null && ($now ?? time()) - (int)$data['time'] > self::VALID_SECONDS;
    }

    private static function decode(string $token): ?array
    {
        if ($token === '' || !ctype_xdigit($token) || strlen($token) % 2 !== 0) {
            return null;
        }
        try {
            $data = decrypt_ids($token);
        } catch (\Throwable $e) {
            return null;   // altered, or made with another key
        }
        if (!is_array($data) || ($data['purpose'] ?? '') !== self::PURPOSE
            || empty($data['customer_id']) || !isset($data['time'], $data['pw'])) {
            return null;
        }
        return $data;
    }

    private static function fingerprint(?string $passwordHash): string
    {
        return substr(hash_hmac('sha256', 'reset|' . (string)$passwordHash, (string)get_setting('app_encrypt_key')), 0, 32);
    }
}
