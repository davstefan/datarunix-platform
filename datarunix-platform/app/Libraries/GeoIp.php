<?php

namespace App\Libraries;

/**
 * Country of an IPv4 address, from a local file (no request leaves the server, nothing is stored).
 *
 * Source: the official NRO delegated statistics (RIPE, ARIN, APNIC, LACNIC, AFRINIC), published daily.
 * File writable/geoip/ipv4.dat: 6-byte records sorted by address = first IP of the range (uint32 BE) + country code
 * ('--' = not assigned); a range ends where the next one starts. Rebuilt monthly by Cron::geoipUpdate().
 * IPv6 is not covered: the site has no AAAA record. Unknown country = '' (the page language decides).
 */
class GeoIp
{
    private const SOURCE = 'https://ftp.ripe.net/pub/stats/ripencc/nro-stats/latest/nro-delegated-stats';
    private const RECORD = 6;
    /** A shorter file is a broken download (there are over 100,000 ranges) */
    private const MIN_RECORDS = 50000;

    private string $file;

    public function __construct(?string $file = null)
    {
        $this->file = $file ?? WRITEPATH . 'geoip/ipv4.dat';
    }

    /** Two-letter country code, or '' when unknown (private or unassigned address, IPv6, missing file). */
    public function country(string $ip): string
    {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !is_file($this->file)) {
            return '';
        }
        $handle = @fopen($this->file, 'rb');
        if (!$handle) {
            return '';
        }
        $target = ip2long($ip);
        $low = 0;
        $high = intdiv((int) fstat($handle)['size'], self::RECORD) - 1;
        $code = '';
        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            fseek($handle, $middle * self::RECORD);
            $record = fread($handle, self::RECORD);
            if ($record === false || strlen($record) !== self::RECORD) {
                $code = '';
                break;
            }
            if (unpack('N', $record)[1] <= $target) {
                $code = substr($record, 4);
                $low = $middle + 1;
            } else {
                $high = $middle - 1;
            }
        }
        fclose($handle);

        // EU / AP: a region, not a country
        return preg_match('/^[A-Z]{2}$/', $code) && !in_array($code, ['EU', 'AP', 'ZZ'], true) ? $code : '';
    }

    /** Age of the data file in days, null when it is missing. */
    public function ageDays(): ?int
    {
        return is_file($this->file) ? intdiv(time() - (int) filemtime($this->file), 86400) : null;
    }

    /**
     * Downloads the statistics and replaces the data file, only if the new one is complete and correct.
     *
     * @return int number of ranges
     */
    public function update(): int
    {
        $dir = dirname($this->file);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('cannot create ' . $dir);
        }
        $source = $dir . '/source.tmp';
        $new = $dir . '/ipv4.tmp';
        try {
            $this->download($source);
            $count = $this->build($source, $new);
            $check = new self($new);
            if (
                $count < self::MIN_RECORDS || $check->country('193.0.6.139') !== 'NL' || $check->country('8.8.8.8') !== 'US'
                || $check->country('86.120.1.1') !== 'RO' || $check->country('10.0.0.1') !== ''
            ) {
                throw new \RuntimeException('the new data failed the checks (' . $count . ' ranges)');
            }
            if (!rename($new, $this->file)) {
                throw new \RuntimeException('cannot replace ' . $this->file);
            }
            return $count;
        } finally {
            foreach ([$source, $new] as $temp) {
                if (is_file($temp)) {
                    unlink($temp);
                }
            }
        }
    }

    private function download(string $target): void
    {
        $handle = fopen($target, 'wb');
        if (!$handle) {
            throw new \RuntimeException('cannot write ' . $target);
        }
        $ch = curl_init(self::SOURCE);
        curl_setopt_array($ch, [
            CURLOPT_FILE           => $handle,
            CURLOPT_FAILONERROR    => true,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 300,
        ]);
        $ok = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        fclose($handle);
        if (!$ok) {
            throw new \RuntimeException('download failed: ' . $error);
        }
    }

    /** Lines: registry|CC|ipv4|first address|number of addresses|date|status|... */
    private function build(string $source, string $target): int
    {
        $ranges = [];
        $handle = fopen($source, 'rb');
        while (($line = fgets($handle)) !== false) {
            $part = explode('|', $line, 8);
            if (
                count($part) < 7 || $part[2] !== 'ipv4' || !preg_match('/^[A-Z]{2}$/', $part[1])
                || !in_array($part[6], ['allocated', 'assigned'], true)
            ) {
                continue;
            }
            $start = ip2long($part[3]);
            $size = (int) $part[4];
            if ($start !== false && $size > 0) {
                $ranges[$start] = pack('N', $size) . $part[1];
            }
        }
        fclose($handle);
        ksort($ranges);

        $out = fopen($target, 'wb');
        $count = 0;
        $next = 0;
        $last = '';
        $write = static function (int $start, string $code) use ($out, &$count, &$last) {
            if ($code !== $last) {
                if (fwrite($out, pack('N', $start) . $code) !== self::RECORD) {
                    throw new \RuntimeException('cannot write the data file');
                }
                $count++;
                $last = $code;
            }
        };
        foreach ($ranges as $start => $value) {
            if ($start > $next) {
                $write($next, '--');
            }
            $write($start, substr($value, 4));
            $next = max($next, $start + unpack('N', $value)[1]);
        }
        if ($next <= 0xFFFFFFFF) {
            $write($next, '--');
        }
        fclose($out);

        return $count;
    }
}
