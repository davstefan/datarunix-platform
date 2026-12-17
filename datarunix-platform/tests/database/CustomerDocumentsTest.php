<?php

use App\Controllers\Admin\Contracts;
use App\Models\Admin\Contracts_model;
use App\Models\Admin\Customers_model;
use App\Models\Admin\Settings_model;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Contract package (Admin\Contracts): one contract per customer and application, annexes with every license,
 * generated as PDF from the HTML templates. Against a copy of the site database; every row and file it creates
 * is removed afterwards. Set DOCS_TEST_KEEP=<folder> to keep a copy of the PDFs (to look at them).
 *
 * @internal
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class CustomerDocumentsTest extends CIUnitTestCase
{
    protected $db;
    private int $customerId = 0;
    private array $licenses = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper(['general', 'datatable', 'date_time', 'url', 'cookie', 'role', 'text', 'language_admin']);
        try {
            $this->db = db_connect('default');
            $this->db->query('SELECT template FROM contracts LIMIT 1');
        } catch (\Throwable $e) {
            $this->markTestSkipped('No database with the documents migration: ' . $e->getMessage());
        }
        // a company with 3 computers (2 START, 1 unlimited) + an expired and a trial license that stay out
        $this->db->table('customers')->insert(['name' => 'Docs Test & Co SRL', 'email' => 'docstest' . bin2hex(random_bytes(3)) . '@example.com',
            'language' => 'ro', 'account_type' => 'no_account', 'active' => 1, 'record_status_code' => 'insert']);
        $this->customerId = (int)$this->db->insertID();
        $this->db->table('customers_billing_addresses')->insert(['customer_id' => $this->customerId, 'billing_type' => 'legal',
            'billing_company' => 'Docs Test & Co SRL', 'billing_tax_code' => 'RO12345678', 'billing_trade_register' => 'J33/1/2020',
            'billing_company_representative' => 'Ion <Popescu>', 'billing_representative_function' => 'Administrator',
            'billing_address' => 'Str. Testului 1', 'billing_email' => 'office@docs.example', 'billing_phone' => '0740000000',
            'billing_active' => 1, 'record_status_code' => 'insert']);
        $lic = function (string $user, array $over = []) {
            $this->db->table('customers_has_applications')->insert(array_merge(['customer_id' => $this->customerId, 'application_id' => 1,
                'product_id' => 1, 'username' => $user, 'startdate' => date('Y-m-d'), 'enddate' => date('Y-m-d', strtotime('+364 days')),
                'unlimited' => 0, 'license_type' => 'standard', 'storage_mode' => 'local_cloud', 'custom_quota_gb' => 50,
                'active' => 1, 'record_status_code' => 'insert'], $over));
            $this->licenses[] = (int)$this->db->insertID();
        };
        $lic('docstest_laptop_contabilitate');
        $lic('docstest_laptop_hr', ['storage_mode' => 'local', 'custom_quota_gb' => null]);
        $lic('docstest_server', ['unlimited' => 1, 'enddate' => null]);
        $lic('docstest_old_pc', ['enddate' => date('Y-m-d', strtotime('-3 days'))]);
        $lic('docstest_trial', ['license_type' => 'trial']);
    }

    protected function tearDown(): void
    {
        if ($this->customerId) {
            $model = new Contracts_model();
            foreach ($this->db->table('contracts')->where('customer_id', $this->customerId)->get()->getResultArray() as $c) {
                $model->DeleteContract($c['contract_id']);
            }
            @rmdir($model->ContractsDir('Docs Test & Co SRL'));
            $this->db->table('customers_has_applications')->where('customer_id', $this->customerId)->delete();
            $this->db->table('customers_billing_addresses')->where('customer_id', $this->customerId)->delete();
            $this->db->table('customers')->where('customer_id', $this->customerId)->delete();
        }
        parent::tearDown();
    }

    private function controller(array $perm = ['permission_r' => 1, 'permission_w' => 1, 'permission_a' => 1, 'permission_d' => 1]): Contracts
    {
        $c = (new \ReflectionClass(Contracts::class))->newInstanceWithoutConstructor();
        $set = function ($name, $value) use ($c) {
            $p = new \ReflectionProperty($c, $name);
            $p->setValue($c, $value);
        };
        $set('db', $this->db);
        $set('contractsModel', new Contracts_model());
        $set('customersModel', new Customers_model());
        $set('settingsModel', new Settings_model());
        $set('templatesPath', APPPATH . 'Libraries/Documents/templates/');
        $set('roles', ['contracts' => $perm]);
        $set('response', service('response'));
        $set('request', service('request'));
        return $c;
    }

    private function json($response): array
    {
        return json_decode((string)$response->getBody(), true) ?? [];
    }

    public function testPackageWithEveryLicense(): void
    {
        $c = $this->controller();
        $nomenclator = (new Contracts_model())->GetContractNomenclator();

        // annexes need the contract first
        $r = $this->json($c->generate('anexa1_specificatii', $this->customerId, 1));
        $this->assertSame('NO_CONTRACT', $r['error'] ?? null, json_encode($r));

        $r = $this->json($c->generate_package($this->customerId, 1));
        $this->assertTrue($r['success'] ?? false, json_encode($r));
        $this->assertSame(array_keys(Contracts::TEMPLATES), $r['generated']);

        $docs = $this->db->table('contracts')->where('customer_id', $this->customerId)->orderBy('contract_id')->get()->getResultArray();
        $this->assertCount(5, $docs);
        $number = $nomenclator['contract_serie'] . '-' . $nomenclator['contract_crt_no'];
        $this->assertSame([$number, 'contract', null], [$docs[0]['contract_number'], $docs[0]['contract_type'], $docs[0]['customer_has_application_id']]);
        foreach (array_slice($docs, 1) as $annex) {
            $this->assertSame(['annex', $docs[0]['contract_id']], [$annex['contract_type'], $annex['parent_contract_id']]);
        }

        // one contract per customer and application: a new version keeps the number; a second package only renews the annexes
        $v2 = $this->json($c->generate('contract', $this->customerId, 1));
        $this->assertTrue($v2['success'] ?? false, json_encode($v2));
        $this->assertSame($number, $this->db->table('contracts')->where('contract_id', $v2['contract_id'])->get()->getRowArray()['contract_number']);
        $this->assertSame($nomenclator['contract_crt_no'] + 1, (int)(new Contracts_model())->GetContractNomenclator()['contract_crt_no'], 'no new number');
        // the package renews the contract too while it is neither signed nor sent (same number)...
        $r = $this->json($c->generate_package($this->customerId, 1));
        $this->assertSame(array_keys(Contracts::TEMPLATES), $r['generated']);
        // ...also when it was sent (it was not signed)...
        $this->db->table('contracts')->where('customer_id', $this->customerId)->where('template', 'contract')
            ->update(['sent_at' => date('Y-m-d H:i:s'), 'sent_to' => 'client@example.com']);
        $r = $this->json($c->generate_package($this->customerId, 1));
        $this->assertSame(array_keys(Contracts::TEMPLATES), $r['generated']);
        // ...but never a signed contract: then only the annexes
        $signedContract = $this->db->table('contracts')->where('customer_id', $this->customerId)->where('template', 'contract')
            ->orderBy('contract_id', 'DESC')->get()->getRowArray();
        $this->db->table('contracts')->where('contract_id', $signedContract['contract_id'])->update(['signed_file' => 'contract-semnat-test.pdf']);
        $r = $this->json($c->generate_package($this->customerId, 1));
        $this->assertSame(array_slice(array_keys(Contracts::TEMPLATES), 1), $r['generated']);
        $this->assertTrue($r['contract_kept']);
        (new Contracts_model())->IncrementContractCrtNo((int)$nomenclator['contract_crt_no'] - 1); // give the number back

        // the earlier versions were not signed nor sent: only the latest 5 documents remain
        $docs = $this->db->table('contracts')->where('customer_id', $this->customerId)->orderBy('contract_id')->get()->getResultArray();
        $this->assertCount(5, $docs);

        $model = new Contracts_model();
        $keep = getenv('DOCS_TEST_KEEP') ?: '';
        $texts = [];
        foreach ($docs as $d) {
            $path = $model->ContractFilePath($model->GetContract($d['contract_id']));
            $this->assertNotNull($path, $d['name']);
            $pdf = file_get_contents($path);
            $this->assertStringStartsWith('%PDF-', $pdf);
            if ($keep) {
                copy($path, rtrim($keep, '/\\') . '/' . $d['template'] . '.pdf');
            }
            $texts[$d['template']] = $pdf;
        }
        // every variable of every template is filled in; the client's data is escaped
        $call = function (string $method, ...$args) use ($c) {
            $m = new \ReflectionMethod($c, $method);
            return $m->invoke($c, ...$args);
        };
        $vars = array_merge(
            $call('buildClientVariables', (new Customers_model())->GetCustomerForDocument($this->customerId)),
            $call('buildLicenseVariables', $model->GetDocumentLicenses($this->customerId, 1)),
            $call('buildContractVariables', $number),
            $call('buildCompanyVariables')
        );
        foreach (array_keys(Contracts::TEMPLATES) as $tpl) {
            $html = $call('renderHtml', $tpl, $vars);
            $this->assertDoesNotMatchRegularExpression('/\$\{[A-Z_]+\}/', $html, $tpl);
            $this->assertStringNotContainsString('<Popescu>', $html, $tpl . ': escaped');
        }
        $a1 = $call('renderHtml', 'anexa1_specificatii', $vars);
        foreach (['docstest_laptop_contabilitate', 'docstest_laptop_hr', 'docstest_server'] as $u) {
            $this->assertStringContainsString($u, $a1);
        }
        $this->assertStringNotContainsString('docstest_old_pc', $a1);
        $this->assertStringNotContainsString('docstest_trial', $a1);
        $this->assertStringContainsString('Docs Test &amp; Co SRL', $a1);
    }

    public function testListPackageCardAndEmail(): void
    {
        $c = $this->controller();
        $this->assertTrue($this->json($c->generate_package($this->customerId, 1))['success'] ?? false);
        (new Contracts_model())->IncrementContractCrtNo((int)(new Contracts_model())->GetContractNomenclator()['contract_crt_no'] - 2);
        $docs = $this->db->table('contracts')->where('customer_id', $this->customerId)->orderBy('contract_id')->get()->getResultArray();

        // the list: 5 generated documents, "not signed", each with its "upload signed copy" button
        $_GET = ['iDisplayStart' => 0, 'iDisplayLength' => 50, 'sEcho' => 1, 'iSortCol_0' => 0, 'sSortDir_0' => 'asc', 'iColumns' => 8, 'sSearch' => ''];
        $rows = $this->json($c->contracts_server_side($this->customerId))['aaData'];
        $this->assertCount(5, $rows);
        foreach ($rows as $row) {
            $this->assertStringContainsString('warning-box', $row[6], 'generated, not signed yet');
        }
        $this->assertStringContainsString('contracts/uploadsigned/' . $docs[0]['contract_id'] . '"', implode('', array_column($rows, 0)));

        // signed copy: kept next to the generated file; the state becomes "signed"
        $model = new Contracts_model();
        $dir = $model->ContractsDir('Docs Test & Co SRL');
        file_put_contents($dir . 'contract-semnat-1.pdf', "%PDF-1.4 signed");
        $this->assertTrue($model->SetSignedFile((int)$docs[0]['contract_id'], 'contract-semnat-1.pdf'));
        $signed = $model->GetContract((int)$docs[0]['contract_id']);
        $this->assertSame($dir . 'contract-semnat-1.pdf', $model->ContractFilePath($signed, 'signed_file'));
        $this->assertNotNull($model->ContractFilePath($signed));

        // package card: contract signed, annexes generated, a button to send them
        ob_start();
        $c->package($this->customerId, 1);
        $card = ob_get_clean();
        $this->assertSame(1, substr_count($card, 'doc-state doc-state-signed'));
        $this->assertSame(4, substr_count($card, 'doc-state doc-state-generated'));
        $this->assertStringContainsString('contracts/sendemail/' . $this->customerId . '/1', $card);
        $this->assertStringContainsString('contracts/generate/contract/', $card, 'a new version of the contract');

        // e-mail: the signed contract + the annexes, to the client, marked as sent
        $test = $this;
        $this->mails = [];
        \CodeIgniter\Config\Services::injectMock('email', new class ($test) {
            private $t; private array $m = [];
            public function __construct($t) { $this->t = $t; }
            public function setTo($to) { $this->m = ['to' => $to, 'files' => []]; return $this; }
            public function setFrom($e, $n = '') { return $this; }
            public function setReplyTo($e, $n = '') { $this->m['reply'] = $e; return $this; }
            public function attach($f, $d = '', $n = null) { $this->m['files'][] = $n; return $this; }
            public function setSubject($s) { $this->m['subject'] = $s; return $this; }
            public function setMessage($b) { $this->m['body'] = $b; return $this; }
            public function send($a = true) { $this->t->mails[] = $this->m; return true; }
            public function printDebugger($i = []) { return ''; }
        });
        $post = ['customer_id' => $this->customerId, 'email' => 'client@docs.example', 'message' => "Bună ziua,\n<b>vă rog</b>",
                 'documents' => array_column($docs, 'contract_id')];
        $_POST = $post;
        service('request')->setGlobal('post', $post);
        $r = $this->json($c->sendemail_ajax());
        $this->assertSame('success', $r['status'] ?? null, json_encode($r));
        $this->assertCount(1, $this->mails);
        $mail = $this->mails[0];
        $this->assertSame('client@docs.example', $mail['to']);
        $this->assertCount(5, $mail['files']);
        $this->assertSame('contract-semnat-1.pdf', $mail['files'][0], 'the signed copy is sent');
        $this->assertStringContainsString($docs[0]['contract_number'], $mail['subject']);
        $this->assertStringContainsString('&lt;b&gt;vă rog&lt;/b&gt;', $mail['body']);
        $this->assertSame(5, $this->db->table('contracts')->where('customer_id', $this->customerId)->where('sent_to', 'client@docs.example')->countAllResults());

        // another customer's document is never attached
        $post['documents'] = [(int)$this->db->table('contracts')->where('customer_id <>', $this->customerId)->get()->getRowArray()['contract_id']];
        $_POST = $post;
        service('request')->setGlobal('post', $post);
        $this->assertSame('error', $this->json($c->sendemail_ajax())['status'] ?? null);
    }

    public function testNewVersionReplacesUnseenOnes(): void
    {
        $c = $this->controller();
        $model = new Contracts_model();
        $crt = (int)$model->GetContractNomenclator()['contract_crt_no'];
        $this->assertTrue($this->json($c->generate_package($this->customerId, 1))['success'] ?? false);
        $model->IncrementContractCrtNo($crt - 1); // give the number back
        $count = fn(string $tpl) => $this->db->table('contracts')->where('customer_id', $this->customerId)->where('template', $tpl)->countAllResults();
        $row = fn(string $tpl) => $this->db->table('contracts')->where('customer_id', $this->customerId)->where('template', $tpl)
            ->orderBy('contract_id', 'DESC')->get()->getRowArray();

        // not signed, not sent: the old annex 1 and its PDF are gone
        $old = $model->GetContract((int)$row('anexa1_specificatii')['contract_id']);
        $oldPath = $model->ContractFilePath($old);
        $this->assertTrue($this->json($c->generate('anexa1_specificatii', $this->customerId, 1))['success']);
        $this->assertSame(1, $count('anexa1_specificatii'));
        $this->assertFileDoesNotExist($oldPath);

        // sent but not signed: replaced as well (no duplicates)
        $this->db->table('contracts')->where('contract_id', $row('anexa2_sla')['contract_id'])->update(['sent_at' => date('Y-m-d H:i:s'), 'sent_to' => 'x@example.com']);
        $this->assertTrue($this->json($c->generate('anexa2_sla', $this->customerId, 1))['success']);
        $this->assertSame(1, $count('anexa2_sla'));

        // signed: kept next to the new version
        $this->db->table('contracts')->where('contract_id', $row('anexa3_preturi')['contract_id'])->update(['signed_file' => 'anexa3-semnat-test.pdf']);
        $this->assertTrue($this->json($c->generate('anexa3_preturi', $this->customerId, 1))['success']);
        $this->assertSame(2, $count('anexa3_preturi'));

        // a new contract version: same number, the old one gone, the annexes moved to it
        $oldContract = $row('contract');
        $r = $this->json($c->generate('contract', $this->customerId, 1));
        $this->assertSame(1, $count('contract'));
        $newContract = $row('contract');
        $this->assertSame([(string)$r['contract_id'], $oldContract['contract_number']], [(string)$newContract['contract_id'], $newContract['contract_number']]);
        $this->assertSame(0, $this->db->table('contracts')->where('parent_contract_id', $oldContract['contract_id'])->countAllResults());
        $this->assertSame(5, $this->db->table('contracts')->where('customer_id', $this->customerId)->where('parent_contract_id', $newContract['contract_id'])->countAllResults(),
            'annexes 1, 2, 3 (signed + new), 4');

        // an open signing link that held a replaced version is cancelled
        $model = new Contracts_model();
        $this->db->table('document_sign_requests')->insert(['customer_id' => $this->customerId, 'application_id' => 1, 'token_hash' => hash('sha256', 'tok' . $this->customerId),
            'email' => 'x@example.com', 'documents' => json_encode([(int)$row('anexa1_specificatii')['contract_id']]), 'status' => 'pending',
            'expires_at' => date('Y-m-d H:i:s', strtotime('+1 day')), 'created_at' => date('Y-m-d H:i:s')]);
        $this->assertTrue($this->json($c->generate('anexa1_specificatii', $this->customerId, 1))['success']);
        $this->assertSame('cancelled', $this->db->table('document_sign_requests')->where('customer_id', $this->customerId)->get()->getRow()->status);
        $this->db->table('document_sign_requests')->where('customer_id', $this->customerId)->delete();
        $this->assertSame([], $model->CleanupSupersededVersions($this->customerId, 1), 'nothing left to clean');
    }

    public function testDiscountAndNegotiatedPrice(): void
    {
        $c = $this->controller();
        // 10% for every license in force (not the expired one, not the trial)
        $_POST = ['customer_id' => $this->customerId, 'application_id' => 1, 'discount' => '10'];
        service('request')->setGlobal('post', $_POST);
        $r = $this->json($c->discount_ajax());
        $this->assertSame('success', $r['status'] ?? null, json_encode($r));
        $by = fn(string $user) => $this->db->table('customers_has_applications')->where('customer_id', $this->customerId)->where('username', $user)->get()->getRowArray();
        $this->assertEquals(10, $by('docstest_laptop_hr')['discount_percent']);
        $this->assertNull($by('docstest_old_pc')['discount_percent']);
        $this->assertNull($by('docstest_trial')['discount_percent']);

        // the unlimited license gets a negotiated total price
        $this->db->table('customers_has_applications')->where('customer_id', $this->customerId)->where('username', 'docstest_server')->update(['custom_price' => 1000]);

        $model = new Contracts_model();
        $licenses = $model->GetDocumentLicenses($this->customerId, 1);
        $price = (float)$licenses[0]['product_price'];
        $p = Contracts::licensePrice($licenses[0], 12);
        $this->assertEqualsWithDelta([$price * 12, $price * 1.2, $price * 10.8], [$p['gross'], $p['discount'], $p['net']], 0.01);
        $unl = Contracts::licensePrice(array_values(array_filter($licenses, fn($l) => $l['username'] === 'docstest_server'))[0], 0);
        $this->assertSame([1000.0, 100.0, 900.0, null], [$unl['gross'], $unl['discount'], $unl['net'], $unl['months']]);
        $this->assertNull(Contracts::licensePrice(['unlimited' => 1, 'product_price' => 39], 0)['gross'], 'unlimited, no price: agreed separately');

        $vars = (new \ReflectionMethod($c, 'buildLicenseVariables'))->invoke($c, $licenses);
        $months = (new \ReflectionMethod($c, 'months'))->invoke($c, $licenses[0]['startdate'], $licenses[0]['enddate']);
        $gross = 2 * $price * $months + 1000;
        $html = $vars['PRICES_TABLE'];
        $this->assertStringContainsString(number_format($gross, 2, ',', '.'), $html, 'total before discount');
        $this->assertStringContainsString('-' . number_format($gross * 0.1, 2, ',', '.'), $html, 'total discount');
        $this->assertStringContainsString(number_format($gross * 0.9, 2, ',', '.'), $html, 'total without VAT');
        $this->assertStringContainsString('10%', $html);

        // empty = no discount
        $_POST = ['customer_id' => $this->customerId, 'application_id' => 1, 'discount' => ''];
        service('request')->setGlobal('post', $_POST);
        $c->discount_ajax();
        $this->assertNull($by('docstest_laptop_hr')['discount_percent']);
        $_POST['discount'] = '150';
        service('request')->setGlobal('post', $_POST);
        $this->assertSame('error', $this->json($c->discount_ajax())['status']);

        if ($keep = getenv('DOCS_TEST_KEEP')) {
            $_POST = ['customer_id' => $this->customerId, 'application_id' => 1, 'discount' => '10'];
            service('request')->setGlobal('post', $_POST);
            $c->discount_ajax();
            $c->generate('contract', $this->customerId, 1);
            $r = $this->json($c->generate('anexa3_preturi', $this->customerId, 1));
            copy($model->ContractFilePath($model->GetContract($r['contract_id'])), rtrim($keep, '/\\') . '/anexa3_discount.pdf');
            $model->IncrementContractCrtNo((int)$model->GetContractNomenclator()['contract_crt_no'] - 2);
        }
    }

    public function testProviderSignatureOnOff(): void
    {
        $dir = WRITEPATH . 'signature/';
        $saved = [];
        foreach (['signature.png', 'signature.jpg', 'off'] as $f) { // keep a real signature, if there is one
            if (is_file($dir . $f)) {
                $saved[$f] = file_get_contents($dir . $f);
                unlink($dir . $f);
            }
        }
        $c = $this->controller();
        $html = fn() => (new \ReflectionMethod($c, 'signatureHtml'))->invoke($c);
        try {
            $this->assertSame('', $html(), 'no image: the blank line for a hand signature');
            @mkdir($dir, 0750, true);
            $png = imagecreatetruecolor(20, 10);
            imagepng($png, $dir . 'signature.png');
            $this->assertStringStartsWith('<img src="data:image/png;base64,', $html());

            $_POST = ['on' => '0'];
            service('request')->setGlobal('post', $_POST);
            $this->assertFalse($this->json($c->signature_toggle())['on']);
            $this->assertSame('', $html(), 'switched off');
            $_POST = ['on' => '1'];
            service('request')->setGlobal('post', $_POST);
            $this->assertTrue($this->json($c->signature_toggle())['on']);
            $this->assertNotSame('', $html());

            $this->assertSame('success', $this->json($c->signature_delete())['status']);
            $this->assertFileDoesNotExist($dir . 'signature.png');
            $this->assertSame('', $html());
        } finally {
            foreach (['signature.png', 'signature.jpg', 'off'] as $f) {
                @unlink($dir . $f);
            }
            foreach ($saved as $f => $data) {
                file_put_contents($dir . $f, $data);
            }
        }
    }

    public array $mails = [];

    public function testNoLicensesNoPermission(): void
    {
        $this->db->table('customers_has_applications')->where('customer_id', $this->customerId)->where('license_type', 'standard')
            ->update(['active' => 0]);
        $this->assertSame('NO_LICENSES', $this->json($this->controller()->generate('contract', $this->customerId, 1))['error'] ?? null);
        $r = $this->json($this->controller(['permission_r' => 1, 'permission_w' => 0, 'permission_a' => 0, 'permission_d' => 0])
            ->generate('contract', $this->customerId, 1));
        $this->assertSame('error', $r['status'] ?? null);
        $this->assertSame(0, $this->db->table('contracts')->where('customer_id', $this->customerId)->countAllResults());
    }

    public function testOnlyLicensesInForceGoInTheAnnexes(): void
    {
        $names = array_column((new Contracts_model())->GetDocumentLicenses($this->customerId, 1), 'username');
        $this->assertSame(['docstest_laptop_contabilitate', 'docstest_laptop_hr', 'docstest_server'], $names);
    }
}
