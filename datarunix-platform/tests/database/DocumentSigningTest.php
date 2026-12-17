<?php

use App\Controllers\Admin\Contracts;
use App\Libraries\DocumentSigner;
use App\Models\Admin\Contracts_model;
use App\Models\Admin\Customers_model;
use App\Models\Admin\Settings_model;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Online signing of the contract documents (App\Libraries\DocumentSigner + Admin\Contracts::signrequest_ajax),
 * against a copy of the site database. No e-mail leaves (mock); every row and file it creates is removed.
 * DOCS_TEST_KEEP=<folder> keeps a copy of a signed PDF.
 *
 * @internal
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class DocumentSigningTest extends CIUnitTestCase
{
    protected $db;
    private int $customerId = 0;
    public array $mails = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['general', 'datatable', 'date_time', 'url', 'cookie', 'role', 'text', 'language_admin']);
        try {
            $this->db = db_connect('default');
            $this->db->query('SELECT 1 FROM document_sign_requests LIMIT 1');
        } catch (\Throwable $e) {
            $this->markTestSkipped('No database with the signing migration: ' . $e->getMessage());
        }
        $this->db->table('customers')->insert(['name' => 'Sign Test SRL', 'email' => 'signtest' . bin2hex(random_bytes(3)) . '@example.com',
            'language' => 'ro', 'account_type' => 'no_account', 'active' => 1, 'record_status_code' => 'insert']);
        $this->customerId = (int)$this->db->insertID();
        $this->db->table('customers_billing_addresses')->insert(['customer_id' => $this->customerId, 'billing_type' => 'legal',
            'billing_company' => 'Sign Test SRL', 'billing_tax_code' => 'RO11223344', 'billing_company_representative' => 'Maria Ionescu',
            'billing_address' => 'Str. Semnăturii 2', 'billing_email' => 'office@signtest.example', 'billing_active' => 1, 'record_status_code' => 'insert']);
        $this->db->table('customers_has_applications')->insert(['customer_id' => $this->customerId, 'application_id' => 1, 'product_id' => 1,
            'username' => 'signtest_pc1', 'startdate' => date('Y-m-d'), 'enddate' => date('Y-m-d', strtotime('+364 days')), 'unlimited' => 0,
            'license_type' => 'standard', 'storage_mode' => 'local_cloud', 'active' => 1, 'record_status_code' => 'insert']);

        $test = $this;
        \CodeIgniter\Config\Services::injectMock('email', new class ($test) {
            private $t; private array $m = [];
            public function __construct($t) { $this->t = $t; }
            public function setTo($to) { $this->m = ['to' => $to, 'files' => []]; return $this; }
            public function setFrom($e, $n = '') { return $this; }
            public function setReplyTo($e, $n = '') { return $this; }
            public function attach($f, $d = '', $n = null) { $this->m['files'][] = $f; return $this; }
            public function setSubject($s) { $this->m['subject'] = $s; return $this; }
            public function setMessage($b) { $this->m['body'] = $b; return $this; }
            public function send($a = true) { $this->t->mails[] = $this->m; return true; }
            public function printDebugger($i = []) { return ''; }
        });
    }

    protected function tearDown(): void
    {
        if ($this->customerId) {
            $model = new Contracts_model();
            foreach ($this->db->table('contracts')->where('customer_id', $this->customerId)->get()->getResultArray() as $c) {
                $model->DeleteContract($c['contract_id']);
            }
            $dir = $model->ContractsDir('Sign Test SRL');
            foreach (glob($dir . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($dir);
            $this->db->table('document_sign_requests')->where('customer_id', $this->customerId)->delete();
            $this->db->table('customers_has_applications')->where('customer_id', $this->customerId)->delete();
            $this->db->table('customers_billing_addresses')->where('customer_id', $this->customerId)->delete();
            $this->db->table('customers')->where('customer_id', $this->customerId)->delete();
        }
        parent::tearDown();
    }

    private function controller(): Contracts
    {
        $c = (new \ReflectionClass(Contracts::class))->newInstanceWithoutConstructor();
        foreach ([
            'db' => $this->db, 'contractsModel' => new Contracts_model(), 'customersModel' => new Customers_model(),
            'settingsModel' => new Settings_model(), 'templatesPath' => APPPATH . 'Libraries/Documents/templates/',
            'roles' => ['contracts' => ['permission_r' => 1, 'permission_w' => 1, 'permission_a' => 1, 'permission_d' => 1]],
            'response' => service('response'), 'request' => service('request'),
        ] as $k => $v) {
            (new \ReflectionProperty($c, $k))->setValue($c, $v);
        }
        return $c;
    }

    private function json($response): array
    {
        return json_decode((string)$response->getBody(), true) ?? [];
    }

    private function signature(): string
    {
        $im = imagecreatetruecolor(400, 150);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 255, 255, 255, 127));
        imagesetthickness($im, 4);
        imageline($im, 20, 120, 380, 30, imagecolorallocate($im, 15, 31, 92));
        ob_start();
        imagepng($im);
        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    /** The package generated + a request sent through the admin; -> [token, request, documents]. */
    private function requestSent(): array
    {
        $c = $this->controller();
        $model = new Contracts_model();
        $crt = (int)$model->GetContractNomenclator()['contract_crt_no'];
        $this->assertTrue($this->json($c->generate_package($this->customerId, 1))['success'] ?? false);
        $model->IncrementContractCrtNo($crt - 1); // give the number back
        $ids = array_column($this->db->table('contracts')->where('customer_id', $this->customerId)->get()->getResultArray(), 'contract_id');

        // the send form lists every freshly generated document (none is taken for an old version)
        ob_start();
        $c->signrequest_form($this->customerId, 1);
        $form = ob_get_clean();
        $this->assertSame(5, substr_count($form, 'name="documents[]"'), 'all 5 documents can be sent');
        $this->assertStringNotContainsString('alert-warning', $form);

        $_POST =['customer_id' => $this->customerId, 'application_id' => 1, 'email' => 'semnatar@signtest.example', 'message' => '', 'documents' => $ids];
        service('request')->setGlobal('post', $_POST);
        $r = $this->json($c->signrequest_ajax());
        $this->assertSame('success', $r['status'] ?? null, json_encode($r));
        $this->assertCount(1, $this->mails);
        $this->assertSame('semnatar@signtest.example', $this->mails[0]['to']);
        preg_match('#documents/sign/([A-Za-z0-9_-]{40,60})#', $this->mails[0]['body'], $m);
        $this->assertNotEmpty($m[1] ?? '', 'the link is in the e-mail');
        $signer = new DocumentSigner();
        $request = $signer->findByToken($m[1]);
        $this->assertSame('pending', DocumentSigner::state($request));
        $this->assertNotSame($m[1], $request['token_hash'], 'only the hash is stored');
        return [$m[1], $request, $ids];
    }

    public function testSignOnline(): void
    {
        [$token, $request, $ids] = $this->requestSent();
        $signer = new DocumentSigner();
        $this->assertCount(5, $signer->documents($request));
        $this->assertSame(5, $this->db->table('contracts')->where('customer_id', $this->customerId)->where('sent_to', 'semnatar@signtest.example')->countAllResults());

        // no code yet, then a wrong one
        $sig = $this->signature();
        $this->assertSame(['error' => 'f-sign-code-expired'], $signer->sign($request, '123456', 'Maria Ionescu', 'Administrator', $sig, '203.0.113.9', 'UA'));
        $this->mails = [];
        $this->assertNull($signer->sendCode($request));
        $this->assertSame('f-sign-code-wait', $signer->sendCode($signer->getRequest((int)$request['sign_request_id'])), 'one code a minute');
        preg_match('/(\d{6})/', $this->mails[0]['subject'], $m);
        $code = $m[1];
        $request = $signer->getRequest((int)$request['sign_request_id']);
        $wrong = $code === '000000' ? '111111' : '000000';
        $this->assertSame(['error' => 'f-sign-code-wrong'], $signer->sign($request, $wrong, 'Maria Ionescu', '', $sig, '203.0.113.9', 'UA'));
        $request = $signer->getRequest((int)$request['sign_request_id']);
        $this->assertSame(['error' => 'f-sign-signature-required'], $signer->sign($request, $code, 'Maria Ionescu', '', 'data:image/png;base64,AAAA', '203.0.113.9', 'UA'));
        $this->assertSame(['error' => 'f-sign-name-required'], $signer->sign($request, $code, 'M', '', $sig, '203.0.113.9', 'UA'));

        // signed
        $this->mails = [];
        $r = $signer->sign($request, $code, 'Maria Ionescu', 'Administrator', $sig, '203.0.113.9', 'Mozilla/5.0 Test');
        $this->assertTrue($r['ok'] ?? false, json_encode($r));
        $request = $signer->getRequest((int)$request['sign_request_id']);
        $this->assertSame(['signed', 'Maria Ionescu', '203.0.113.9'], [$request['status'], $request['signer_name'], $request['signer_ip']]);
        $this->assertNull($request['code_hash']);

        $model = new Contracts_model();
        foreach ($ids as $id) {
            $doc = $model->GetContract((int)$id);
            $this->assertSame(['online', (string)$request['sign_request_id']], [$doc['signed_method'], (string)$doc['sign_request_id']]);
            $signedPath = $model->ContractFilePath($doc, 'signed_file');
            $this->assertNotNull($signedPath);
            $this->assertStringStartsWith('%PDF-', (string)file_get_contents($signedPath));
            $this->assertGreaterThan(filesize($model->ContractFilePath($doc)), filesize($signedPath), 'signature + certificate page');
        }
        if ($keep = getenv('DOCS_TEST_KEEP')) {
            $contract = $model->GetContract((int)$this->db->table('contracts')->where('customer_id', $this->customerId)->where('template', 'contract')->get()->getRow()->contract_id);
            copy($model->ContractFilePath($contract, 'signed_file'), rtrim($keep, '/\\') . '/contract_signed_online.pdf');
        }

        // e-mails: the client gets the 5 signed PDFs, the office is told
        $this->assertCount(2, $this->mails);
        $this->assertSame('semnatar@signtest.example', $this->mails[0]['to']);
        $this->assertCount(5, $this->mails[0]['files']);
        $this->assertStringContainsString('Maria Ionescu', $this->mails[1]['body']);

        // the link now only shows the signed documents
        $this->assertSame(['error' => 'f-sign-link-invalid'], $signer->sign($request, $code, 'Maria Ionescu', '', $sig, '203.0.113.9', 'UA'));
        $this->assertSame('f-sign-link-invalid', $signer->sendCode($request));
    }

    public function testExpiredCancelledAndReplaced(): void
    {
        [$token, $request] = $this->requestSent();
        $signer = new DocumentSigner();
        $id = (int)$request['sign_request_id'];

        $this->db->table('document_sign_requests')->where('sign_request_id', $id)->update(['expires_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->assertSame('expired', DocumentSigner::state($signer->getRequest($id)));
        $this->assertNull($signer->openRequest($this->customerId, 1));
        $this->assertSame('f-sign-link-invalid', $signer->sendCode($signer->getRequest($id)));

        $this->db->table('document_sign_requests')->where('sign_request_id', $id)->update(['expires_at' => date('Y-m-d H:i:s', strtotime('+1 day'))]);
        $this->assertSame($id, (int)$signer->openRequest($this->customerId, 1)['sign_request_id']);
        $signer->cancel($id);
        $this->assertSame('cancelled', DocumentSigner::state($signer->getRequest($id)));

        // a document generated before the snapshots cannot go into a request
        $model = new Contracts_model();
        $docs = $signer->documents($signer->getRequest($id));
        @unlink(\App\Libraries\DocumentPdf::snapshotName($model->ContractFilePath($docs[0])));
        $this->assertFalse($signer->hasSnapshot($docs[0]));
        $ids = array_map(fn($d) => (int)$d['contract_id'], $docs);
        $this->assertCount(count($ids) - 1, $signer->signableDocuments($this->customerId, $ids));
        // the send form names it and still offers the others
        ob_start();
        $this->controller()->signrequest_form($this->customerId, 1);
        $form = ob_get_clean();
        $this->assertStringContainsString('alert-warning', $form);
        $this->assertStringNotContainsString('value="' . (int)$docs[0]['contract_id'] . '"', $form);
        $this->assertSame(count($ids) - 1, substr_count($form, 'name="documents[]"'));

        $this->assertNull($signer->findByToken('x'), 'malformed link');
        $this->assertNull($signer->findByToken(str_repeat('A', 43)), 'unknown link');
        $this->assertNull($signer->decodeSignature('data:image/png;base64,' . base64_encode('not a png')));
    }
}
