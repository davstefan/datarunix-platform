<?php

use App\Libraries\LoginGuard;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Failed logins are limited: 5 for one account from one IP (then 15 minutes), 20 an hour from one IP.
 *
 * @internal
 */
final class LoginGuardTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();
    }

    protected function tearDown(): void
    {
        cache()->clean();
        parent::tearDown();
    }

    public function testFiveFailuresLockTheAccountFromThatIp(): void
    {
        $g = new LoginGuard('admin', '10.0.0.1');
        for ($i = 0; $i < LoginGuard::MAX_PER_ACCOUNT - 1; $i++) {
            $g->failed('ana@firma.ro');
            $this->assertSame(0, $g->waitSeconds('ana@firma.ro'), "after " . ($i + 1) . " failures");
        }
        $g->failed('ana@firma.ro');
        $wait = $g->waitSeconds('ana@firma.ro');
        $this->assertGreaterThan(LoginGuard::LOCK_SECONDS - 5, $wait);
        $this->assertLessThanOrEqual(LoginGuard::LOCK_SECONDS, $wait);
        $this->assertGreaterThan(0, $g->waitSeconds(' ANA@firma.ro '), 'same account, other spelling');
    }

    public function testAnotherIpIsNotLockedOut(): void
    {
        $attacker = new LoginGuard('admin', '10.0.0.66');
        for ($i = 0; $i < LoginGuard::MAX_PER_ACCOUNT; $i++) {
            $attacker->failed('ana@firma.ro');
        }
        $this->assertGreaterThan(0, $attacker->waitSeconds('ana@firma.ro'));
        $this->assertSame(0, (new LoginGuard('admin', '10.0.0.1'))->waitSeconds('ana@firma.ro'),
                          'the real admin, elsewhere, can still log in');
    }

    public function testTheIpIsLimitedWhateverTheAccount(): void
    {
        $g = new LoginGuard('customer', '10.0.0.2');
        for ($i = 0; $i < LoginGuard::MAX_PER_IP; $i++) {
            $g->failed("user$i@firma.ro");   // a different account each time: never 5 for one
        }
        $this->assertGreaterThan(0, $g->waitSeconds('new@firma.ro'));
    }

    public function testSuccessClearsTheAccountCounter(): void
    {
        $g = new LoginGuard('admin', '10.0.0.3');
        for ($i = 0; $i < LoginGuard::MAX_PER_ACCOUNT - 1; $i++) {
            $g->failed('ana@firma.ro');
        }
        $g->succeeded('ana@firma.ro');
        $g->failed('ana@firma.ro');
        $this->assertSame(0, $g->waitSeconds('ana@firma.ro'), 'counting starts again after a good login');
    }

    public function testAdminAndCustomerCountersAreSeparate(): void
    {
        $customer = new LoginGuard('customer', '10.0.0.4');
        for ($i = 0; $i < LoginGuard::MAX_PER_ACCOUNT; $i++) {
            $customer->failed('ana@firma.ro');
        }
        $this->assertSame(0, (new LoginGuard('admin', '10.0.0.4'))->waitSeconds('ana@firma.ro'));
    }
}
