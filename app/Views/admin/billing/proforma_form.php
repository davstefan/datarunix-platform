<?php

/** @var array $lic, $plans, $problems; float $vat */
$isTrial = ($lic['license_type'] ?? '') === 'trial';
$fill = fn(string $key, array $vars) => strtr(l($key), array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_values($vars)));
?>
<form method="post" novalidate data-async-modal action="<?php echo site_url('admin/billing/create_ajax'); ?>" id="form_billing_proforma">
    <div class="modal-header">
        <h5><?php echo esc($fill('a-billing-form-title', ['license' => $lic['username']])); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true"><i class="fal fa-times"></i></span></button>
    </div>
    <div class="modal-body">
        <input type="hidden" name="license_id" value="<?php echo (int)$lic['customer_has_application_id']; ?>">
        <p class="mb-2">
            <strong><?php echo esc($lic['customer_name']); ?></strong><br>
            <?php echo esc($fill('a-billing-form-current-plan', [
                'plan' => ($plans[(int)$lic['product_id']]['name'] ?? '-') . ($isTrial ? ' ' . l('a-billing-form-trial-suffix') : ''),
                'end' => $lic['enddate'] ? date('d.m.Y', strtotime($lic['enddate'])) : '-',
            ])); ?>
        </p>

        <?php if ($problems): ?>
            <div class="alert alert-warning"><?php echo esc($fill('a-billing-form-incomplete', ['missing' => implode(', ', $problems)])); ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label class="form-label"><?php echo l('a-billing-form-what'); ?></label>
            <select class="form-control billing-quote" name="purpose">
                <option value="renew"><?php echo l($isTrial ? 'a-billing-form-renew-trial' : 'a-billing-form-renew'); ?></option>
                <?php if (!$isTrial): ?><option value="upgrade"><?php echo l('a-billing-form-upgrade'); ?></option><?php endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo l('a-billing-form-plan'); ?></label>
            <select class="form-control billing-quote required" name="product_id">
                <?php foreach ($plans as $id => $p): ?>
                    <option value="<?php echo (int)$id; ?>" <?php echo (int)$id === (int)$lic['product_id'] ? 'selected' : ''; ?>>
                        <?php echo esc($fill('a-billing-form-plan-price', ['name' => $p['name'], 'price' => number_format($p['monthly'], 2, ',', '.')])); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="billing_quote" class="border rounded p-2 bg-faded small">...</div>

        <div class="custom-control custom-checkbox mt-3">
            <input type="checkbox" class="custom-control-input" id="billing_send_email" name="send_email" value="1" checked>
            <label class="custom-control-label" for="billing_send_email"><?php echo esc($fill('a-billing-form-send-email', ['email' => $lic['customer_email']])); ?></label>
        </div>
        <div id="msg_form_billing_proforma" class="mt-2"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-billing-btn-dismiss'); ?></button>
        <button type="submit" class="btn btn-primary" <?php echo $problems ? 'disabled' : ''; ?>><?php echo l('a-billing-form-issue'); ?></button>
    </div>
</form>
<script>
    (function($) {
        // preview of the amount (computed on the server, exactly as the proforma will be); texts from the dictionary
        var $form = $('#form_billing_proforma'),
            cur = l['a-billing-currency-ron'];

        function quote() {
            var fd = new FormData($form[0]);
            $('#billing_quote').text('...');
            $.ajax({
                    type: 'POST',
                    url: BASE_URL_ADMIN + '/billing/quote_ajax',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                })
                .done(function(d) {
                    var $q = $('#billing_quote').empty();
                    if (d.status !== 'success') {
                        $q.append($('<span class="text-danger"></span>').html(d.message));
                        return;
                    }
                    $q.append($('<div></div>').html(d.line))
                        .append($('<div class="mt-1"></div>').text(l['a-billing-quote-net'] + ': ' + d.net + ' ' + cur + '  |  ' +
                            l['a-billing-quote-vat'] + ' ' + d.vat_rate + '%: ' + d.vat + ' ' + cur))
                        .append($('<div class="font-weight-bold"></div>').text(l['a-billing-quote-total'] + ': ' + d.gross + ' ' + cur));
                })
                .fail(function() {
                    $('#billing_quote').text(l['a-billing-quote-failed']);
                });
        }
        $form.on('change', '.billing-quote', quote);
        quote();
    })(jQuery);
</script>