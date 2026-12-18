<?php

/**
 * Proforma / invoice body for DocumentPdf::render() (mPDF), in the DataRunix colors (from the logo: #003d6d, #009ee3).
 * Every value comes from the database and is escaped here; every label comes from the dictionary.
 * @var string $title, $number, $date, ?string $due, array $supplier, array $customer, array $lines,
 *      float $vat_rate, string $currency, $net, $vat, $gross, ?string $vat_note, ?string $payment_note
 */
$m = fn($v) => number_format((float)$v, 2, ',', '.');
$D = fn(string $k, array $vars = []) => esc(\App\Libraries\Dict::doc($k, $vars));
$dark = '#003d6d';
$light = '#d6effb';
$withVat = $vat_rate > 0;
$cur = esc($currency);
// mPDF does not load local image paths reliably: the logo goes in as data
$logoFile = FCPATH . 'assets/frontend/datarunix/images/logo-dark.png';
$logo = is_file($logoFile) ? 'data:image/png;base64,' . base64_encode((string)file_get_contents($logoFile)) : '';
$line = function (string $label, $value) use ($D): string {
    $value = trim((string)$value);
    return $value === '' ? '' : $D($label) . ': ' . esc($value) . '<br>';
};
// the table always reaches the same height (lined, as on a printed invoice form)
$filler = max(8, 80 - 9 * count($lines) - ($withVat ? 12 : 0) - ($payment_note ? 14 : 0)); // one page also with VAT totals + payment note
$cell = 'border-left:1px solid ' . $dark . ';border-right:1px solid ' . $dark . ';padding:5px 6px;vertical-align:top;font-size:9pt';
?>
<table width="100%" style="border-collapse:collapse">
    <tr>
        <td width="52%" style="vertical-align:top;padding:0">
            <?php if ($logo !== ''): ?><img src="<?= $logo ?>" style="height:16mm"><?php endif; ?>
        </td>
        <td width="48%" style="vertical-align:top;padding:0">
            <table width="100%" style="border-collapse:collapse">
                <tr>
                    <td style="background:<?= $light ?>;color:<?= $dark ?>;font-size:<?= mb_strlen($title) > 10 ? 17 : 22 ?>pt;padding:3mm 4mm 2mm 4mm"><?= esc($title) ?></td>
                </tr>
                <tr>
                    <td style="background:<?= $dark ?>;color:#ffffff;font-size:9pt;padding:2mm 4mm;line-height:1.4">
                        <?= $D('a-billing-doc-number') ?>: <?= esc($number) ?><br>
                        <?= $D('a-billing-doc-date') ?>: <?= esc($date) ?>
                        <?php if ($due): ?><br><?= $D('a-billing-doc-valid-until') ?>: <?= esc($due) ?><?php endif; ?>
                            <?php if ($withVat): ?><br><?= $D('a-billing-doc-vat-rate') ?>: <?= esc((string)$vat_rate) ?>%<?php endif; ?>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<table width="100%" style="border-collapse:collapse;margin-top:8mm">
    <tr>
        <td width="52%" style="vertical-align:top;font-size:9pt;line-height:1.35;padding:0 4mm 0 0">
            <?= $D('a-billing-doc-supplier') ?>:<br>
            <strong style="font-size:10.5pt"><?= esc($supplier['name']) ?></strong><br>
            <?= $line('a-billing-doc-cui', $supplier['cui']) ?>
            <?= $line('a-billing-doc-reg', $supplier['reg']) ?>
            <?= $line('a-billing-doc-address', $supplier['address']) ?>
            <?= $line('a-billing-doc-phone', $supplier['phone']) ?>
            <?= $line('a-billing-doc-email', $supplier['email']) ?>
            <br>
            <?= $line('a-billing-doc-bank', $supplier['bank']) ?>
            <?= $line('a-billing-doc-iban-ron', $supplier['iban']) ?>
            <?= $line('a-billing-doc-iban-eur', $supplier['iban_eur'] ?? '') ?>
            <?= $line('a-billing-doc-swift', $supplier['swift'] ?? '') ?>
        </td>
        <td width="48%" style="vertical-align:top;font-size:9pt;line-height:1.35;padding:0">
            <?= $D('a-billing-doc-customer') ?>:<br>
            <strong style="font-size:10.5pt"><?= esc($customer['name']) ?></strong><br>
            <?= $line('a-billing-doc-cui', $customer['cui']) ?>
            <?= $line('a-billing-doc-reg', $customer['reg']) ?>
            <?= $line('a-billing-doc-address', $customer['address']) ?>
        </td>
    </tr>
</table>

<table width="100%" style="border-collapse:collapse;margin-top:8mm;border:1px solid <?= $dark ?>">
    <thead>
        <tr>
            <?php
            $th = 'background:' . $dark . ';color:#ffffff;font-size:9pt;font-weight:normal;padding:5px 6px;border:1px solid ' . $dark . ';text-align:center';
            $sub = '<br><span style="font-size:7.5pt">-' . $cur . '-</span>';
            ?>
            <th style="<?= $th ?>" width="6%"><?= $D('a-billing-doc-col-no') ?></th>
            <th style="<?= $th ?>"><?= $D('a-billing-doc-col-name') ?></th>
            <th style="<?= $th ?>" width="7%"><?= $D('a-billing-doc-col-um') ?></th>
            <th style="<?= $th ?>" width="7%"><?= $D('a-billing-doc-col-qty') ?></th>
            <th style="<?= $th ?>" width="13%"><?= $D('a-billing-doc-col-price') ?><?= $withVat ? '<br><span style="font-size:7.5pt">' . $D('a-billing-doc-col-without-vat') . '</span>' : '' ?><?= $sub ?></th>
            <th style="<?= $th ?>" width="13%"><?= $D('a-billing-doc-col-net') ?><?= $withVat ? '<br><span style="font-size:7.5pt">' . $D('a-billing-doc-col-without-vat') . '</span>' : '' ?><?= $sub ?></th>
            <?php if ($withVat): ?><th style="<?= $th ?>" width="11%"><?= $D('a-billing-doc-col-vat') ?><?= $sub ?></th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($lines as $i => $l): ?>
            <tr>
                <td style="<?= $cell ?>;text-align:center;border-bottom:1px solid <?= $dark ?>"><?= $i + 1 ?></td>
                <td style="<?= $cell ?>;border-bottom:1px solid <?= $dark ?>"><?= esc($l['name']) ?></td>
                <td style="<?= $cell ?>;text-align:center;border-bottom:1px solid <?= $dark ?>"><?= esc((string)$l['unit']) ?></td>
                <td style="<?= $cell ?>;text-align:center;border-bottom:1px solid <?= $dark ?>"><?= esc((string)(int)$l['qty']) ?></td>
                <td style="<?= $cell ?>;text-align:right;border-bottom:1px solid <?= $dark ?>"><?= $m($l['price']) ?></td>
                <td style="<?= $cell ?>;text-align:right;border-bottom:1px solid <?= $dark ?>"><?= $m($l['net']) ?></td>
                <?php if ($withVat): ?><td style="<?= $cell ?>;text-align:right;border-bottom:1px solid <?= $dark ?>"><?= $m($l['vat']) ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <tr>
            <?php for ($c = 0; $c < ($withVat ? 7 : 6); $c++): ?>
                <td style="<?= $cell ?>;height:<?= $filler ?>mm">&nbsp;</td>
            <?php endfor; ?>
        </tr>
    </tbody>
</table>

<table width="100%" style="border-collapse:collapse;margin-top:5mm">
    <?php if ($withVat): ?>
        <tr>
            <td width="60%"></td>
            <td style="font-size:9.5pt;padding:1mm 0;color:<?= $dark ?>"><?= $D('a-billing-doc-total-net') ?>:</td>
            <td style="font-size:9.5pt;padding:1mm 0;text-align:right;color:<?= $dark ?>"><?= $m($net) ?> <?= $cur ?></td>
        </tr>
        <tr>
            <td></td>
            <td style="font-size:9.5pt;padding:1mm 0;color:<?= $dark ?>"><?= $D('a-billing-doc-total-vat') ?> <?= esc((string)$vat_rate) ?>%:</td>
            <td style="font-size:9.5pt;padding:1mm 0;text-align:right;color:<?= $dark ?>"><?= $m($vat) ?> <?= $cur ?></td>
        </tr>
    <?php endif; ?>
    <tr>
        <td colspan="3" style="text-align:right;font-size:14pt;color:<?= $dark ?>;padding:2mm 0 2mm 0;border-bottom:1px solid #c8ced6">
            <?= $D('a-billing-doc-total-due') ?>: <?= $m($gross) ?> <?= $cur ?>
        </td>
    </tr>
</table>

<?php if ($vat_note): ?>
    <p style="font-size:8.5pt;margin:3mm 0 0 0;color:#334155"><?= esc($vat_note) ?></p>
<?php endif; ?>
<?php if ($payment_note): ?>
    <p style="font-size:8.5pt;margin:2mm 0 0 0;padding:2mm 3mm;border-left:3px solid #009ee3;background:#eef8fd"><?= esc($payment_note) ?></p>
<?php endif; ?>

<table width="100%" style="border-collapse:collapse;margin-top:6mm">
    <tr>
        <td width="30%" style="text-align:center;font-size:7pt;color:#475569"><?= $D('a-billing-doc-signature') ?></td>
        <td></td>
    </tr>
</table>