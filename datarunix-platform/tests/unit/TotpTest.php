<?php

use App\Libraries\Totp;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The 6-digit codes of the admin login (two-factor). Checked against the RFC 6238 test vectors, so any authenticator
 * app gives the same codes.
 *
 * @internal
 */
final class TotpTest extends CIUnitTestCase
{
    // RFC 6238 appendix B, SHA-1: the ASCII secret "12345678901234567890"
    private const RFC_SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function testRfc6238Vectors(): void
    {
        // the RFC gives 8 digits; a 6-digit code is the last 6 of them
        $vectors = [59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471',
                    1234567890 => '89005924', 2000000000 => '69279037'];
        foreach ($vectors as $time => $eight) {
            $this->assertSame(substr($eight, -6), Totp::code(self::RFC_SECRET, Totp::step($time)), "T=$time");
        }
    }

    public function testBase32RoundTrip(): void
    {
        $this->assertSame(self::RFC_SECRET, Totp::base32Encode('12345678901234567890'));
        $this->assertSame('12345678901234567890', Totp::base32Decode(self::RFC_SECRET));
        $this->assertSame('12345678901234567890', Totp::base32Decode('gezd gnbv gy3t qojq gezd gnbv gy3t qojq'));
        $this->assertSame('', Totp::base32Decode('NOT*BASE32'));
    }

    public function testNewSecretIs160Bits(): void
    {
        $a = Totp::newSecret();
        $this->assertSame(32, strlen($a));
        $this->assertSame(20, strlen(Totp::base32Decode($a)));
        $this->assertNotSame($a, Totp::newSecret());
    }

    public function testVerifyAcceptsOneStepOfClockDrift(): void
    {
        $t = 1234567890;
        $step = Totp::step($t);
        foreach ([-1, 0, 1] as $d) {
            $code = Totp::code(self::RFC_SECRET, $step + $d);
            $this->assertSame($step + $d, Totp::verify(self::RFC_SECRET, $code, null, $t));
        }
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step + 2), null, $t));
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $step - 2), null, $t));
    }

    public function testAUsedCodeCannotBeUsedAgain(): void
    {
        $t = 1234567890;
        $code = Totp::code(self::RFC_SECRET, Totp::step($t));
        $used = Totp::verify(self::RFC_SECRET, $code, null, $t);
        $this->assertNotNull($used);
        $this->assertNull(Totp::verify(self::RFC_SECRET, $code, $used, $t), 'replay of the same code');
        $this->assertNull(Totp::verify(self::RFC_SECRET, Totp::code(self::RFC_SECRET, $used - 1), $used, $t),
                          'an older code after a newer one');
    }

    public function testMalformedCodes(): void
    {
        $t = 1234567890;
        $code = Totp::code(self::RFC_SECRET, Totp::step($t));
        $this->assertNotNull(Totp::verify(self::RFC_SECRET, substr($code, 0, 3) . ' ' . substr($code, 3), null, $t),
                             'a space in the middle, as some apps show it');
        foreach (['', '12345', '1234567', 'abcdef', '00000a'] as $bad) {
            $this->assertNull(Totp::verify(self::RFC_SECRET, $bad, null, $t), $bad);
        }
        $this->assertNull(Totp::verify('', '123456', null, $t), 'no secret, no login');
    }

    public function testUriForTheQrCode(): void
    {
        $uri = Totp::uri('ABC', 'ana@firma.ro', 'DataRunix Admin');
        $this->assertSame('otpauth://totp/DataRunix%20Admin:ana%40firma.ro?secret=ABC&issuer=DataRunix%20Admin'
                          . '&algorithm=SHA1&digits=6&period=30', $uri);
    }
}
