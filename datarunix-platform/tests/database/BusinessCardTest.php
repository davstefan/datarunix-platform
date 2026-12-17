<?php

use App\Controllers\Admin\Business_card;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

// Turnstile passes only with this token here (the real helper calls Cloudflare); defined before the helpers are loaded
if (!function_exists('is_valid_turnstile')) {
    function is_valid_turnstile($response)
    {
        return $response === 'ok-token';
    }
}

/**
 * Electronic business card (Frontend\BusinessCard + Admin\Business_card) against a copy of the site database with
 * the business card migration. No e-mail leaves; the rows it creates (source "phpunit-card") are removed.
 *
 * @internal
 */
final class BusinessCardTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected $db;
    public array $mails = [];
    private string $slug = '';

    protected function setUp(): void
    {
        parent::setUp();
        helper(['general', 'url']);
        try {
            $this->db = db_connect('default');
            $this->db->query('SELECT 1 FROM card_events LIMIT 1');
            $this->db->query('SELECT 1 FROM card_leads LIMIT 1');
        } catch (\Throwable $e) {
            $this->markTestSkipped('No database with the business card migration: ' . $e->getMessage());
        }
        $this->slug = (string)(config('Custom')->site_config['business_card']['card_slug'] ?? '');
        $test = $this;
        Services::injectMock('email', new class ($test) {
            private $t; private array $m = [];
            public function __construct($t) { $this->t = $t; }
            public function __call($n, $a) { if ($n === 'setTo') { $this->m = ['to' => $a[0]]; } if ($n === 'setSubject') { $this->m['subject'] = $a[0]; } if ($n === 'setMessage') { $this->m['body'] = $a[0]; } return $this; }
            public function send($auto = true) { $this->t->mails[] = $this->m; return true; }
            public function printDebugger($i = []) { return ''; }
        });
        cache()->delete('card_lead_' . md5('0.0.0.0'));
        $this->cleanup();
    }

    protected function tearDown(): void
    {
        $this->cleanup();
        parent::tearDown();
    }

    private function cleanup(): void
    {
        if ($this->db) {
            $this->db->table('card_events')->where('source', 'phpunit-card')->delete();
            $this->db->table('card_leads')->where('source', 'phpunit-card')->delete();
        }
    }

    private function body($result): string
    {
        return html_entity_decode((string)$result->response()->getBody(), ENT_QUOTES, 'UTF-8');
    }

    private function json($result): array
    {
        $raw = (string)$result->response()->getBody();
        $j = json_decode($raw, true);
        return is_array($j) ? $j : (json_decode(html_entity_decode(strip_tags($raw)), true) ?? []);
    }

    private function events(string $action): int
    {
        return $this->db->table('card_events')->where('source', 'phpunit-card')->where('action', $action)->countAllResults();
    }

    public function testPageAndVcard(): void
    {
        $this->assertNotSame('', $this->slug);
        $page = $this->get($this->slug . '?s=phpunit-card');
        $page->assertStatus(200);
        $html = $this->body($page);
        $this->assertStringContainsString((string)get_setting('card_name'), $html);
        $this->assertStringContainsString('creativesoftware.ro/proiecte', $html);
        $this->assertStringContainsString('?trial=1', $html, 'the trial button opens the form on datarunix.com');
        $this->assertStringContainsString('/vcard?s=phpunit-card', $html, 'the source follows the links');
        $this->assertSame(1, $this->events('view'));

        $en = $this->body($this->get('en/' . $this->slug . '?s=phpunit-card'));
        $this->assertStringContainsString('<html lang="en">', $en);
        $this->assertStringContainsString('creativesoftware.ro/en/projects', $en);

        $vcard = $this->get($this->slug . '/vcard?s=phpunit-card');
        $vcard->assertStatus(200);
        $this->assertStringContainsString('text/vcard', $vcard->response()->getHeaderLine('Content-Type'));
        $v = (string)$vcard->response()->getBody();
        $this->assertStringStartsWith("BEGIN:VCARD\r\nVERSION:3.0\r\n", $v);
        $this->assertStringContainsString('FN:' . get_setting('card_name'), $v);
        $this->assertStringContainsString('TEL;TYPE=CELL,VOICE:' . get_setting('card_phone'), $v);
        $this->assertStringContainsString("END:VCARD\r\n", $v);
        $this->assertStringStartsWith('attachment', $vcard->response()->getHeaderLine('Content-Disposition'), 'computer: the file');
        $inline = $this->get($this->slug . '/vcard?inline=1&s=phpunit-card');
        $this->assertStringStartsWith('inline', $inline->response()->getHeaderLine('Content-Disposition'), 'iPhone: opened as a new contact');

        // Android: the file downloads, with a hint to open it (no intent: Chrome refuses the contacts app)
        $this->assertStringContainsString('id="saveHint"', $html);
        $this->assertStringContainsString((string)l('f-card-save-android-hint'), $html);
        $this->assertStringNotContainsString('intent:#Intent', $html);
        $this->assertSame(2, $this->events('vcard'), 'the file and the inline one');
    }

    public function testQrApp(): void
    {
        $page = $this->get($this->slug . '/qr');
        $page->assertStatus(200);
        $html = $this->body($page);
        $this->assertStringContainsString('rel="manifest" href="' . site_url($this->slug . '/qr/manifest.webmanifest') . '"', $html);
        $this->assertStringContainsString('libs/qrcode-generator/qrcode.min.js', $html, 'the QR library is local (offline)');
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
        $this->assertStringContainsString(json_encode(site_url('en/' . $this->slug) . '?s=telefon', JSON_UNESCAPED_SLASHES), $html, 'both languages, marked "telefon"');
        $this->assertSame(0, $this->db->table('card_events')->where('source', 'telefon')->where('created_at >=', date('Y-m-d H:i:s', time() - 5))->countAllResults(), 'opening the app is not a scan');

        $m = json_decode((string)$this->get($this->slug . '/qr/manifest.webmanifest')->response()->getBody(), true);
        $this->assertSame(['standalone', site_url($this->slug . '/qr')], [$m['display'], $m['start_url']]);
        $this->assertCount(3, $m['icons']);
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(FCPATH . substr($icon['src'], strlen(site_url())));
        }

        $sw = $this->get($this->slug . '/qr/sw.js');
        $this->assertStringContainsString('javascript', $sw->response()->getHeaderLine('Content-Type'));
        $this->assertSame((string)parse_url(site_url($this->slug . '/qr'), PHP_URL_PATH), $sw->response()->getHeaderLine('Service-Worker-Allowed'));
        $this->assertStringContainsString("addEventListener('fetch'", (string)$sw->response()->getBody());
    }

    public function testTrackOnlyKnownButtons(): void
    {
        $this->post($this->slug . '/track', ['action' => 'whatsapp', 's' => 'phpunit-card'])->assertStatus(204);
        $this->post($this->slug . '/track', ['action' => 'drop table', 's' => 'phpunit-card'])->assertStatus(204);
        $this->assertSame(1, $this->events('whatsapp'));
        $this->assertSame(0, $this->db->table('card_events')->where('source', 'phpunit-card')->where('action', 'drop table')->countAllResults());
    }

    public function testLead(): void
    {
        $form = ['name' => 'Ion <b>Pop</b>', 'company' => 'Firma Test', 'email' => 'ion@example.com', 'phone' => '',
                 'interest' => 'app', 'message' => "Vreau o aplicație\n<script>x</script>", 's' => 'phpunit-card', 'cf-turnstile-response' => 'ok-token'];

        $this->assertSame('error', $this->json($this->post($this->slug . '/lead', ['email' => '', 'phone' => ''] + $form))['status'] ?? null, 'no e-mail and no phone');
        $this->assertSame('error', $this->json($this->post($this->slug . '/lead', ['cf-turnstile-response' => 'bad'] + $form))['status'] ?? null, 'Turnstile');
        $this->assertSame(0, $this->db->table('card_leads')->where('source', 'phpunit-card')->countAllResults());

        $r = $this->json($this->post($this->slug . '/lead', $form));
        $this->assertSame('success', $r['status'] ?? null, json_encode($r));
        $lead = $this->db->table('card_leads')->where('source', 'phpunit-card')->get()->getRowArray();
        $this->assertSame(['Ion Pop', 'app', 'new'], [$lead['name'], $lead['interest'], $lead['status']], 'tags removed');
        $this->assertStringNotContainsString('<script>', (string)$lead['message']);
        $this->assertSame(1, $this->events('lead'));
        $this->assertCount(1, $this->mails, 'the office is told');
        $this->assertStringContainsString('Ion Pop', $this->mails[0]['subject']);
    }

    public function testAdminStats(): void
    {
        $this->get($this->slug . '?s=phpunit-card');
        $this->post($this->slug . '/track', ['action' => 'call', 's' => 'phpunit-card']);
        $c = (new \ReflectionClass(Business_card::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($c, 'db'))->setValue($c, $this->db);
        $stats = $c->stats();
        $this->assertGreaterThanOrEqual(1, $stats['views_today']);
        $this->assertCount(30, $stats['daily']);
        $this->assertGreaterThanOrEqual(1, $stats['daily'][date('Y-m-d')]);
        $this->assertContains('phpunit-card', array_column($stats['sources'], 'source'));
        $this->assertGreaterThanOrEqual(1, $stats['actions']['call']['month']);
    }
}
