<?php

namespace App\Libraries;

/**
 * The e-Factura XML (UBL 2.1, CIUS-RO 1.0.1) of an invoice, from invoices_head + invoices_rows. No database, no
 * network (tests/unit/EfacturaXmlTest.php). Ported from ScoalaRutiera (Invoices_model::generateEfacturaXml), with:
 *
 * - VAT rate 0 = the supplier is NOT a VAT payer: category "O" (outside the scope of VAT), no percent, exemption
 *   reason VATEX-EU-O and, as EN 16931 rule BR-O-02 requires, no VAT identifier of the seller or of the buyer
 *   (both identified by their CUI in PartyLegalEntity). ScoalaRutiera used "Z" (zero rate), which is for VAT payers.
 * - VAT rate > 0: category "S" with the percent; VAT identifiers with the country prefix (RO...).
 * - Payment by bank transfer (42) with the supplier's IBAN.
 *
 * A missing county for a Romanian address is an error (ANAF refuses it): the invoice must be corrected first.
 * Errors are dictionary keys (EfacturaDataError): this class has no database.
 */
class EfacturaXml
{
    private const CUSTOMIZATION = 'urn:cen.eu:en16931:2017#compliant#urn:efactura.mfinante.ro:CIUS-RO:1.0.1';

    private const COUNTIES = [
        'ALBA' => 'AB',
        'ARAD' => 'AR',
        'ARGES' => 'AG',
        'BACAU' => 'BC',
        'BIHOR' => 'BH',
        'BISTRITA NASAUD' => 'BN',
        'BOTOSANI' => 'BT',
        'BRASOV' => 'BV',
        'BRAILA' => 'BR',
        'BUZAU' => 'BZ',
        'CARAS SEVERIN' => 'CS',
        'CALARASI' => 'CL',
        'CLUJ' => 'CJ',
        'CONSTANTA' => 'CT',
        'COVASNA' => 'CV',
        'DAMBOVITA' => 'DB',
        'DOLJ' => 'DJ',
        'GALATI' => 'GL',
        'GIURGIU' => 'GR',
        'GORJ' => 'GJ',
        'HARGHITA' => 'HR',
        'HUNEDOARA' => 'HD',
        'IALOMITA' => 'IL',
        'IASI' => 'IS',
        'ILFOV' => 'IF',
        'MARAMURES' => 'MM',
        'MEHEDINTI' => 'MH',
        'MURES' => 'MS',
        'NEAMT' => 'NT',
        'OLT' => 'OT',
        'PRAHOVA' => 'PH',
        'SATU MARE' => 'SM',
        'SALAJ' => 'SJ',
        'SIBIU' => 'SB',
        'SUCEAVA' => 'SV',
        'TELEORMAN' => 'TR',
        'TIMIS' => 'TM',
        'TULCEA' => 'TL',
        'VASLUI' => 'VS',
        'VALCEA' => 'VL',
        'VRANCEA' => 'VN',
    ];

    /**
     * @param array $invoice invoices_head row
     * @param array $rows    invoices_rows rows
     * @throws EfacturaDataError (dictionary key + values) when something required is missing
     */
    public static function build(array $invoice, array $rows): string
    {
        if (!$rows) {
            throw new EfacturaDataError('a-efactura-xml-no-lines');
        }
        $currency = strtoupper((string)($invoice['invoice_head_currency'] ?? 'RON')) ?: 'RON';
        $vatPercent = BillingPlan::vatPercent($invoice['invoice_head_c_vat'] ?? 0);
        $vatPayer = $vatPercent > 0;

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $root = $dom->createElementNS('urn:oasis:names:specification:ubl:schema:xsd:Invoice-2', 'Invoice');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $root->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');
        $dom->appendChild($root);

        $date = date('Y-m-d', strtotime((string)$invoice['invoice_head_date']));
        $number = trim((string)$invoice['invoice_head_serie'] . (string)$invoice['invoice_head_no']);
        if ($number === '') {
            throw new EfacturaDataError('a-efactura-xml-no-number');
        }
        $root->appendChild(self::node($dom, 'cbc:CustomizationID', self::CUSTOMIZATION));
        $root->appendChild(self::node($dom, 'cbc:ID', $number));
        $root->appendChild(self::node($dom, 'cbc:IssueDate', $date));
        $root->appendChild(self::node($dom, 'cbc:DueDate', $date));
        $root->appendChild(self::node($dom, 'cbc:InvoiceTypeCode', '380'));
        if (!empty($invoice['invoice_head_vat_note'])) {
            $root->appendChild(self::node($dom, 'cbc:Note', mb_substr((string)$invoice['invoice_head_vat_note'], 0, 300)));
        }
        $root->appendChild(self::node($dom, 'cbc:DocumentCurrencyCode', $currency));

        $root->appendChild(self::party($dom, 'cac:AccountingSupplierParty', [
            'name' => $invoice['invoice_head_supplier_name'] ?? '',
            'tax_code' => $invoice['invoice_head_supplier_tax_code'] ?? '',
            'trade_register' => $invoice['invoice_head_supplier_trade_register'] ?? '',
            'address' => $invoice['invoice_head_supplier_social_center'] ?? '',
            'city' => $invoice['invoice_head_supplier_city'] ?? '',
            'region' => $invoice['invoice_head_supplier_region_code'] ?? '',
            'country' => $invoice['invoice_head_supplier_country_code'] ?? 'RO',
            'phone' => $invoice['invoice_head_supplier_phone'] ?? '',
            'email' => $invoice['invoice_head_supplier_email'] ?? '',
        ], $vatPayer, 'a-efactura-xml-supplier'));

        $legal = ($invoice['invoice_head_type'] ?? 'legal') !== 'individual';
        $root->appendChild(self::party($dom, 'cac:AccountingCustomerParty', [
            'name' => $legal ? ($invoice['invoice_head_customer_company_name'] ?? '') : ($invoice['invoice_head_customer_name'] ?? ''),
            'tax_code' => $legal ? ($invoice['invoice_head_customer_company_tax_code'] ?? '') : '',
            'legal_id' => $legal ? '' : '0000000000000',
            'trade_register' => '',
            'address' => $invoice['invoice_head_customer_address'] ?? '',
            'city' => $invoice['invoice_head_customer_city'] ?? '',
            'region' => ($invoice['invoice_head_customer_region_code'] ?? '') ?: ($invoice['invoice_head_customer_district'] ?? ''),
            'country' => $invoice['invoice_head_customer_country_code'] ?? 'RO',
            'zip' => $invoice['invoice_head_customer_zip_code'] ?? '',
        ], $vatPayer, 'a-efactura-xml-customer'));

        $means = $dom->createElement('cac:PaymentMeans');
        $means->appendChild(self::node($dom, 'cbc:PaymentMeansCode', (string)(int)($invoice['invoice_head_payment_method_id'] ?? 42)));
        $iban = preg_replace('/\s+/', '', (string)($invoice['invoice_head_supplier_iban'] ?? ''));
        if ($iban !== '') {
            $account = $dom->createElement('cac:PayeeFinancialAccount');
            $account->appendChild(self::node($dom, 'cbc:ID', $iban));
            $means->appendChild($account);
        }
        $root->appendChild($means);

        $net = round((float)$invoice['invoice_head_total_without_vat'], 2);
        $vat = round((float)$invoice['invoice_head_total_vat'], 2);
        $gross = round((float)$invoice['invoice_head_total_with_vat'], 2);
        $taxTotal = $dom->createElement('cac:TaxTotal');
        $taxTotal->appendChild(self::amount($dom, 'cbc:TaxAmount', $vat, $currency));
        $subtotal = $dom->createElement('cac:TaxSubtotal');
        $subtotal->appendChild(self::amount($dom, 'cbc:TaxableAmount', $net, $currency));
        $subtotal->appendChild(self::amount($dom, 'cbc:TaxAmount', $vat, $currency));
        $subtotal->appendChild(self::taxCategory($dom, 'cac:TaxCategory', $vatPercent, true));
        $taxTotal->appendChild($subtotal);
        $root->appendChild($taxTotal);

        $totals = $dom->createElement('cac:LegalMonetaryTotal');
        $totals->appendChild(self::amount($dom, 'cbc:LineExtensionAmount', $net, $currency));
        $totals->appendChild(self::amount($dom, 'cbc:TaxExclusiveAmount', $net, $currency));
        $totals->appendChild(self::amount($dom, 'cbc:TaxInclusiveAmount', $gross, $currency));
        $totals->appendChild(self::amount($dom, 'cbc:PayableAmount', $gross, $currency));
        $root->appendChild($totals);

        foreach (array_values($rows) as $i => $row) {
            $line = $dom->createElement('cac:InvoiceLine');
            $line->appendChild(self::node($dom, 'cbc:ID', (string)($i + 1)));
            $qty = (float)($row['invoice_row_quantity'] ?? 1) ?: 1.0;
            $q = self::node($dom, 'cbc:InvoicedQuantity', self::number($qty));
            $q->setAttribute('unitCode', 'H87');
            $line->appendChild($q);
            $line->appendChild(self::amount($dom, 'cbc:LineExtensionAmount', (float)$row['invoice_row_total_without_vat'], $currency));
            $item = $dom->createElement('cac:Item');
            $item->appendChild(self::node($dom, 'cbc:Name', mb_substr(trim(preg_replace('/\s+/', ' ', (string)$row['invoice_row_name'])), 0, 200)));
            $item->appendChild(self::taxCategory($dom, 'cac:ClassifiedTaxCategory', $vatPercent, false));
            $line->appendChild($item);
            $price = $dom->createElement('cac:Price');
            $price->appendChild(self::amount($dom, 'cbc:PriceAmount', abs((float)$row['invoice_row_unit_price']), $currency));
            $line->appendChild($price);
            $root->appendChild($line);
        }

        return $dom->saveXML();
    }

    /** "RO-SV" for Suceava, "RO-B" for Bucharest; '' when it cannot be told */
    public static function countyCode(string $codeOrName): string
    {
        $code = strtoupper(trim($codeOrName));
        $code = preg_replace('/^RO[-_ ]/', '', $code);
        if ($code === 'BU' || $code === 'B') {
            return 'RO-B';
        }
        if (in_array($code, self::COUNTIES, true)) {
            return 'RO-' . $code;
        }
        $text = strtr($codeOrName, [
            'Ă' => 'A',
            'Â' => 'A',
            'Î' => 'I',
            'Ș' => 'S',
            'Ş' => 'S',
            'Ț' => 'T',
            'Ţ' => 'T',
            'ă' => 'a',
            'â' => 'a',
            'î' => 'i',
            'ș' => 's',
            'ş' => 's',
            'ț' => 't',
            'ţ' => 't'
        ]);
        $text = strtoupper($text);
        $text = str_replace(['JUDETUL', 'JUD.', 'MUNICIPIUL', 'MUN.', '-', '_'], ' ', $text);
        $text = preg_replace('/\s+/', ' ', trim($text));
        if (strpos($text, 'BUCURESTI') !== false || strpos($text, 'SECTOR') !== false) {
            return 'RO-B';
        }
        return isset(self::COUNTIES[$text]) ? 'RO-' . self::COUNTIES[$text] : '';
    }

    private static function party(\DOMDocument $dom, string $nodeName, array $p, bool $vatPayer, string $who): \DOMElement
    {
        $country = strtoupper(trim((string)($p['country'] ?: 'RO')));
        $node = $dom->createElement($nodeName);
        $party = $dom->createElement('cac:Party');

        $address = $dom->createElement('cac:PostalAddress');
        $street = trim((string)$p['address']);
        $city = trim((string)$p['city']);
        if ($street === '' || $city === '') {
            throw new EfacturaDataError('a-efactura-xml-address', ['who' => $who]);
        }
        $address->appendChild(self::node($dom, 'cbc:StreetName', $street));
        $county = $country === 'RO' ? self::countyCode((string)$p['region']) : trim((string)$p['region']);
        if ($country === 'RO' && $county === '') {
            throw new EfacturaDataError('a-efactura-xml-county', ['who' => $who]);
        }
        if ($county === 'RO-B') {
            if (!preg_match('/SECTOR\s*([1-6])/iu', $city, $m)) {
                throw new EfacturaDataError('a-efactura-xml-bucharest', ['who' => $who]);
            }
            $city = 'SECTOR' . $m[1];
        }
        $address->appendChild(self::node($dom, 'cbc:CityName', $city));
        if (!empty($p['zip'])) {
            $address->appendChild(self::node($dom, 'cbc:PostalZone', (string)$p['zip']));
        }
        if ($county !== '') {
            $address->appendChild(self::node($dom, 'cbc:CountrySubentity', $county));
        }
        $c = $dom->createElement('cac:Country');
        $c->appendChild(self::node($dom, 'cbc:IdentificationCode', $country));
        $address->appendChild($c);
        $party->appendChild($address);

        $tax = strtoupper(str_replace([' ', '-', '.'], '', (string)$p['tax_code']));
        $digits = preg_replace('/^[A-Z]{2}/', '', $tax);
        // VAT identifier only when the supplier charges VAT (BR-O-02) and only for a VAT-registered party
        $vatId = preg_match('/^[A-Z]{2}/', $tax) ? $tax : ($who === 'a-efactura-xml-supplier' ? $country . $tax : '');
        if ($vatPayer && $tax !== '' && $vatId !== '') {
            $scheme = $dom->createElement('cac:PartyTaxScheme');
            $scheme->appendChild(self::node($dom, 'cbc:CompanyID', $vatId));
            $ts = $dom->createElement('cac:TaxScheme');
            $ts->appendChild(self::node($dom, 'cbc:ID', 'VAT'));
            $scheme->appendChild($ts);
            $party->appendChild($scheme);
        }

        $name = trim((string)$p['name']);
        if ($name === '') {
            throw new EfacturaDataError('a-efactura-xml-name', ['who' => $who]);
        }
        $legal = $dom->createElement('cac:PartyLegalEntity');
        $legal->appendChild(self::node($dom, 'cbc:RegistrationName', $name));
        $legalId = $digits !== '' ? $digits : (string)($p['legal_id'] ?? '');
        if ($legalId !== '') {
            $legal->appendChild(self::node($dom, 'cbc:CompanyID', $legalId));
        }
        $party->appendChild($legal);

        if (!empty($p['phone']) || !empty($p['email'])) {
            $contact = $dom->createElement('cac:Contact');
            if (!empty($p['phone'])) {
                $contact->appendChild(self::node($dom, 'cbc:Telephone', (string)$p['phone']));
            }
            if (!empty($p['email'])) {
                $contact->appendChild(self::node($dom, 'cbc:ElectronicMail', (string)$p['email']));
            }
            $party->appendChild($contact);
        }

        $node->appendChild($party);
        return $node;
    }

    private static function taxCategory(\DOMDocument $dom, string $nodeName, float $vatPercent, bool $withReason): \DOMElement
    {
        $cat = $dom->createElement($nodeName);
        if ($vatPercent > 0) {
            $cat->appendChild(self::node($dom, 'cbc:ID', 'S'));
            $cat->appendChild(self::node($dom, 'cbc:Percent', self::number($vatPercent)));
        } else {
            $cat->appendChild(self::node($dom, 'cbc:ID', 'O'));
            if ($withReason) {
                $cat->appendChild(self::node($dom, 'cbc:TaxExemptionReasonCode', 'VATEX-EU-O'));
            }
        }
        $scheme = $dom->createElement('cac:TaxScheme');
        $scheme->appendChild(self::node($dom, 'cbc:ID', 'VAT'));
        $cat->appendChild($scheme);
        return $cat;
    }

    private static function node(\DOMDocument $dom, string $name, string $value): \DOMElement
    {
        $el = $dom->createElement($name);
        $el->appendChild($dom->createTextNode($value));
        return $el;
    }

    private static function amount(\DOMDocument $dom, string $name, float $value, string $currency): \DOMElement
    {
        $el = self::node($dom, $name, self::number($value));
        $el->setAttribute('currencyID', $currency);
        return $el;
    }

    private static function number(float $n): string
    {
        return number_format($n, 2, '.', '');
    }
}
