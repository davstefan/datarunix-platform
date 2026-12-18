<?php

/** @var array $order, ?array $license */
$fill = fn(string $key, array $vars) => strtr(l($key), array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_values($vars)));
?>
<form method="post" novalidate data-async-modal action="<?php echo site_url('admin/billing/pay_ajax'); ?>" id="form_billing_pay">
    <div class="modal-header">
        <h5><?php echo esc($fill('a-billing-pay-title', ['number' => $order['proforma_serie'] . $order['proforma_no']])); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true"><i class="fal fa-times"></i></span></button>
    </div>
    <div class="modal-body">
        <input type="hidden" name="order_id" value="<?php echo (int)$order['order_head_id']; ?>">
        <p class="mb-3">
            <?php echo esc($fill('a-billing-pay-license', ['customer' => $license['customer_name'] ?? '', 'license' => $license['username'] ?? ''])); ?><br>
            <?php echo l('a-billing-pay-total'); ?>:
            <strong><?php echo number_format((float)$order['order_head_total_with_vat'], 2, ',', '.'); ?> <?php echo esc($order['order_currency']); ?></strong>
        </p>
        <div class="form-group">
            <label class="form-label"><?php echo l('a-billing-pay-date'); ?></label>
            <input type="date" class="form-control required" name="paid_at" value="<?php echo date('Y-m-d'); ?>"
                min="<?php echo esc(substr((string)$order['proforma_date'], 0, 10)); ?>" max="<?php echo date('Y-m-d'); ?>">
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo l('a-billing-pay-amount'); ?></label>
            <input type="text" class="form-control required" name="amount" inputmode="decimal"
                value="<?php echo number_format((float)$order['order_head_total_with_vat'], 2, '.', ''); ?>">
            <span class="help-block"><?php echo l('a-billing-pay-amount-help'); ?></span>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo l('a-billing-pay-reference'); ?></label>
            <input type="text" class="form-control" name="reference" maxlength="100"
                placeholder="<?php echo esc($fill('a-billing-pay-reference-ph', ['date' => date('d.m.Y')]), 'attr'); ?>">
        </div>
        <div class="alert alert-info small mb-0"><?php echo l('a-billing-pay-info'); ?></div>
        <div id="msg_form_billing_pay" class="mt-2"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-billing-btn-dismiss'); ?></button>
        <button type="submit" class="btn btn-success"><?php echo l('a-billing-pay-confirm'); ?></button>
    </div>
</form>