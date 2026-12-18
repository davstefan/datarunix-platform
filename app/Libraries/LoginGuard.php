<?php

namespace App\Libraries;

/**
 * Limits failed logins (password or 2FA code), so a password cannot be guessed by trying many.
 *
 * - one account from one IP: MAX_PER_ACCOUNT failures, then locked for LOCK_SECONDS;
 * - one IP, whatever the account: MAX_PER_IP failures an hour.
 * The account lock is per IP on purpose: someone elsewhere trying the admin's address cannot lock the admin out.
 * Counters live in the cache (file cache on the hosting); a successful login clears the account counter.
 */
class LoginGuard
{
    public const MAX_PER_ACCOUNT = 5;
    public const LOCK_SECONDS = 900;
    public const MAX_PER_IP = 20;
    public const IP_WINDOW = 3600;

    private string $scope;
    private string $ip;

    public function __construct(string $scope, ?string $ip = null)
    {
        $this->scope = preg_replace('/[^a-z0-9_]/', '', strtolower($scope));
        $this->ip = $ip ?? (string)service('request')->getIPAddress();
    }

    /** Seconds until `$account` may try again from this IP; 0 = may try now */
    public function waitSeconds(string $account): int
    {
        $now = time();
        $wait = 0;
        foreach ([[$this->accountKey($account), self::MAX_PER_ACCOUNT], [$this->ipKey(), self::MAX_PER_IP]] as [$key, $max]) {
            $entry = $this->read($key);
            if ($entry['count'] >= $max && $entry['until'] > $now) {
                $wait = max($wait, $entry['until'] - $now);
            }
        }
        return $wait;
    }

    public function failed(string $account): void
    {
        $this->bump($this->accountKey($account), self::LOCK_SECONDS);
        $this->bump($this->ipKey(), self::IP_WINDOW);
    }

    public function succeeded(string $account): void
    {
        cache()->delete($this->accountKey($account));
    }

    private function bump(string $key, int $window): void
    {
        $now = time();
        $entry = $this->read($key);
        if ($entry['until'] <= $now) {
            $entry = ['count' => 0, 'until' => 0];
        }
        $entry['count']++;
        $entry['until'] = $now + $window;   // the lock lasts the whole window after the last failure
        cache()->save($key, $entry, $window);
    }

    /** @return array{count:int, until:int} */
    private function read(string $key): array
    {
        $entry = cache()->get($key);
        if (!is_array($entry) || !isset($entry['count'], $entry['until'])) {
            return ['count' => 0, 'until' => 0];
        }
        return ['count' => (int)$entry['count'], 'until' => (int)$entry['until']];
    }

    private function accountKey(string $account): string
    {
        // cache keys may not hold reserved characters: hashes only
        return 'login_' . $this->scope . '_a_' . hash('sha256', strtolower(trim($account)) . '|' . $this->ip);
    }

    private function ipKey(): string
    {
        return 'login_' . $this->scope . '_ip_' . hash('sha256', $this->ip);
    }
}
