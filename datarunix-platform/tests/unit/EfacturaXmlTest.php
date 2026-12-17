<?php

use App\Libraries\EfacturaDataError;
use App\Libraries\EfacturaXml;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The e-Factura XML, checked without ANAF: what a VAT payer and a non-payer must (not) contain, addresses, order.
 *
 * @internal
 */
final class EfacturaXmlTest extends CIUnitTestCase
{
    private function invoice(array $over = []): array
    {
        return array_merge([
            'invoice_head_serie' => 'DRX', 'invoice_head_no' => '000014', 'invoice_head_date' => '2026-12-01 10:00:00',
            'invoice_head_type' => 'legal', 'invoice_head_c_vat' => '0.00', 'invoice_head_currency' => 'RON',
            'invoice_head_payment_method_id' => 42, 'invoice_head_vat_note' => 'Furnizor neplătitor de TVA.',
            'invoice_head_supplier_name' => 'Exemplu Software SRL', 'invoice_head_supplier_tax_code' => '12345678',
            'invoice_head_supplier_trade_register' => 'J33/100/2022', 'invoice_head_supplier_social_center' => 'Strada Exemplului 1',
            'invoice_head_supplier_city' => 'Suceava', 'invoice_head_supplier_region_code' => 'RO-SV',
            'invoice_head_supplier_country_code' => 'RO', 'invoice_head_supplier_iban' => 'RO49 AAAA 1B31 0075 9384 0000',
            'invoice_head_supplier_phone' => '+40 700 000 000', 'invoice_head_supplier_email' => 'office@datarunix.com',
            'invoice_head_customer_company_name' => 'Ion & Fiii SRL', 'invoice_head_customer_company_tax_code' => 'RO23568248',
            'invoice_head_customer_address' => 'Str. Dimitrie Onciul 7', 'invoice_head_customer_city' => 'Suceava',
            'invoice_head_customer_district' => 'Suceava', 'invoice_head_customer_region_code' => '',
            'invoice_head_customer_country_code' => 'RO', 'invoice_head_customer_zip_code' => '',
            'invoice_head_total_without_vat' => '828.00', 'invoice_head_total_vat' => '0.00', 'invoice_head_total_with_vat' => '828.00',
        ], $over);
    }

    private function rows(float $net = 828, float $vat = 0): array
    {
        return [['invoice_row_name' => "BackupBot BUSINESS\n licență 1 an", 'invoice_row_quantity' => 1, 'invoice_row_unit_price' => $net,
                 'invoice_row_total_without_vat' => $net, 'invoice_row_total_vat' => $vat, 'invoice_row_total_with_vat' => $net + $vat]];
    }

    private function xpath(string $xml): \DOMXPath
    {
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($xml), 'well-formed');
        $x = new \DOMXPath($dom);
        $x->registerNamespace('i', 'urn:oasis:names:specification:ubl:schema:xsd:Invoice-2');
        $x->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $x->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        return $x;
    }

    private function val(\DOMXPath $x, string $q): ?string
    {
        $n = $x->query($q);
        return $n->length ? $n->item(0)->textContent : null;
    }

    public function testNonVatPayerUsesCategoryOWithoutVatIds(): void
    {
        $x = $this->xpath(EfacturaXml::build($this->invoice(), $this->rows()));
        $this->assertSame('DRX000014', $this->val($x, '/i:Invoice/cbc:ID'));
        $this->assertSame('O', $this->val($x, '//cac:TaxTotal//cac:TaxCategory/cbc:ID'));
        $this->assertSame('VATEX-EU-O', $this->val($x, '//cac:TaxTotal//cbc:TaxExemptionReasonCode'));
        $this->assertSame(0, $x->query('//cbc:Percent')->length, 'category O has no percent');
        $this->assertSame(0, $x->query('//cac:PartyTaxScheme')->length, 'BR-O-02: no VAT identifiers');
        $this->assertSame('12345678', $this->val($x, '//cac:AccountingSupplierParty//cac:PartyLegalEntity/cbc:CompanyID'));
        $this->assertSame('23568248', $this->val($x, '//cac:AccountingCustomerParty//cac:PartyLegalEntity/cbc:CompanyID'));
        $this->assertSame('Furnizor neplătitor de TVA.', $this->val($x, '/i:Invoice/cbc:Note'));
    }

    public function testVatPayerUsesCategorySAndVatIds(): void
    {
        $inv = $this->invoice(['invoice_head_c_vat' => '21.00', 'invoice_head_vat_note' => null, 'invoice_head_total_vat' => '173.88',
                               'invoice_head_total_with_vat' => '1001.88']);
        $x = $this->xpath(EfacturaXml::build($inv, $this->rows(828, 173.88)));
        $this->assertSame('S', $this->val($x, '//cac:TaxTotal//cac:TaxCategory/cbc:ID'));
        $this->assertSame('21.00', $this->val($x, '//cac:TaxTotal//cbc:Percent'));
        $this->assertSame('RO12345678', $this->val($x, '//cac:AccountingSupplierParty//cac:PartyTaxScheme/cbc:CompanyID'));
        $this->assertSame('RO23568248', $this->val($x, '//cac:AccountingCustomerParty//cac:PartyTaxScheme/cbc:CompanyID'));
        $this->assertSame('1001.88', $this->val($x, '//cac:LegalMonetaryTotal/cbc:PayableAmount'));
        $this->assertSame('173.88', $this->val($x, '/i:Invoice/cac:TaxTotal/cbc:TaxAmount'));
    }

    public function testCustomerWithoutVatRegistrationHasNoVatId(): void
    {
        $inv = $this->invoice(['invoice_head_c_vat' => 21, 'invoice_head_customer_company_tax_code' => '12345678']);
        $x = $this->xpath(EfacturaXml::build($inv, $this->rows()));
        $this->assertSame(0, $x->query('//cac:AccountingCustomerParty//cac:PartyTaxScheme')->length);
        $this->assertSame('12345678', $this->val($x, '//cac:AccountingCustomerParty//cac:PartyLegalEntity/cbc:CompanyID'));
    }

    public function testAddressesPaymentAndText(): void
    {
        $x = $this->xpath(EfacturaXml::build($this->invoice(), $this->rows()));
        $this->assertSame('RO-SV', $this->val($x, '//cac:AccountingCustomerParty//cbc:CountrySubentity'), 'county from its name');
        $this->assertSame('42', $this->val($x, '//cac:PaymentMeans/cbc:PaymentMeansCode'));
        $this->assertSame('RO49AAAA1B31007593840000', $this->val($x, '//cac:PayeeFinancialAccount/cbc:ID'));
        $this->assertSame('Ion & Fiii SRL', $this->val($x, '//cac:AccountingCustomerParty//cbc:RegistrationName'), 'escaped, not doubled');
        $this->assertSame('BackupBot BUSINESS licență 1 an', $this->val($x, '//cac:InvoiceLine/cac:Item/cbc:Name'));
        // UBL element order inside an address: street, city, zip, county, country
        $names = [];
        foreach ($x->query('//cac:AccountingSupplierParty//cac:PostalAddress/*') as $n) $names[] = $n->localName;
        $this->assertSame(['StreetName', 'CityName', 'CountrySubentity', 'Country'], $names);
    }

    public function testBucharestNeedsTheSector(): void
    {
        $x = $this->xpath(EfacturaXml::build($this->invoice(['invoice_head_customer_district' => 'București',
                                                             'invoice_head_customer_city' => 'Sector 3']), $this->rows()));
        $this->assertSame('SECTOR3', $this->val($x, '//cac:AccountingCustomerParty//cbc:CityName'));
        $this->assertSame('RO-B', $this->val($x, '//cac:AccountingCustomerParty//cbc:CountrySubentity'));
        try {
            EfacturaXml::build($this->invoice(['invoice_head_customer_district' => 'Bucuresti', 'invoice_head_customer_city' => 'Bucuresti']), $this->rows());
            $this->fail('Bucharest without a sector must be refused');
        } catch (EfacturaDataError $e) {
            $this->assertSame('a-efactura-xml-bucharest', $e->key);
        }
    }

    public function testMissingCountyIsRefused(): void
    {
        try {
            EfacturaXml::build($this->invoice(['invoice_head_customer_district' => '']), $this->rows());
            $this->fail('a missing county must be refused');
        } catch (EfacturaDataError $e) {
            $this->assertSame('a-efactura-xml-county', $e->key, 'a dictionary key, not a hardcoded text');
            $this->assertSame(['who' => 'a-efactura-xml-customer'], $e->vars);
        }
    }

    public function testCountyCodes(): void
    {
        $this->assertSame('RO-SV', EfacturaXml::countyCode('Suceava'));
        $this->assertSame('RO-SV', EfacturaXml::countyCode('jud. Suceava'));
        $this->assertSame('RO-SV', EfacturaXml::countyCode('RO-SV'));
        $this->assertSame('RO-BN', EfacturaXml::countyCode('Bistrița-Năsăud'));
        $this->assertSame('RO-B', EfacturaXml::countyCode('Municipiul București'));
        $this->assertSame('', EfacturaXml::countyCode('Atlantida'));
    }
}
