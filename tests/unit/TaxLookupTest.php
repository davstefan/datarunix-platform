<?php

use App\Libraries\TaxLookup;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * How ANAF / VIES answers are read (the services themselves are replaced by canned answers).
 *
 * @internal
 */
final class TaxLookupTest extends CIUnitTestCase
{
    private function lookup(?array $answer): TaxLookup
    {
        return new class ($answer) extends TaxLookup {
            public array $sent = [];
            public function __construct(private ?array $answer) {}
            protected function postJson(string $url, array $body): ?array { $this->sent[] = [$url, $body]; return $this->answer; }
        };
    }

    private function anafFound(array $general, array $inactive = []): array
    {
        return ['cod' => 200, 'found' => [['date_generale' => $general, 'stare_inactiv' => $inactive]], 'notFound' => []];
    }

    public function testAnafFoundActiveInactiveDeleted(): void
    {
        $ok = $this->lookup($this->anafFound(['denumire' => 'EXEMPLU SOFTWARE SRL', 'adresa' => 'Strada Exemplului 1', 'stare_inregistrare' => 'INREGISTRAT din data 01.01.2022']));
        $r = $ok->anaf('12345678');
        $this->assertSame(['found', 'EXEMPLU SOFTWARE SRL', 'Strada Exemplului 1', 'anaf'], [$r['status'], $r['name'], $r['address'], $r['source']]);
        $this->assertSame(12345678, $ok->sent[0][1][0]['cui'], 'ANAF wants the CUI as a number');

        $this->assertSame('inactive', $this->lookup($this->anafFound(['denumire' => 'X SRL', 'stare_inregistrare' => 'RADIERE din data 01.01.2020']))->anaf('123')['status']);
        $this->assertSame('inactive', $this->lookup($this->anafFound(['denumire' => 'X SRL', 'stare_inregistrare' => 'INREGISTRAT'], ['statusInactivi' => true]))->anaf('123')['status']);
    }

    public function testAnafNotFoundAndOutages(): void
    {
        $this->assertSame('not_found', $this->lookup(['cod' => 200, 'found' => [], 'notFound' => [123]])->anaf('123')['status']);
        $this->assertSame('not_found', $this->lookup(null)->anaf('12a')['status'], 'not a CUI: no call at all');
        $this->assertSame('unavailable', $this->lookup(null)->anaf('123')['status'], 'service down is never "not found"');
        $this->assertSame('unavailable', $this->lookup(['cod' => 500, 'message' => 'error'])->anaf('123')['status']);
    }

    public function testVies(): void
    {
        $de = $this->lookup(['valid' => true, 'name' => '---', 'address' => '---']);
        $r = $de->lookup('DE', '123456789');
        $this->assertSame(['found', '', ''], [$r['status'], $r['name'], $r['address']], 'Germany gives no name: the typed one is used');
        $gr = $this->lookup(['valid' => true, 'name' => "ACME  AE\n", 'address' => 'Athens']);
        $this->assertSame('ACME AE', $gr->lookup('GR', '123456789')['name']);
        $this->assertSame('EL', $gr->sent[0][1]['countryCode'], 'Greece is EL in VIES');
        $this->assertSame('not_found', $this->lookup(['valid' => false])->lookup('FR', 'XX123456789')['status']);
        $this->assertSame('unavailable', $this->lookup(['errorWrappers' => [['error' => 'MS_MAX_CONCURRENT_REQ']]])->lookup('IT', '12345678901')['status']);
        $this->assertSame('unavailable', $this->lookup(null)->lookup('US', '123')['status'], 'outside the EU: manual approval');
    }
}
