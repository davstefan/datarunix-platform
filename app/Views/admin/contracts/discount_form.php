<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/discount_ajax'); ?>" id="form_discount_all">
    <div class="modal-header">
        <h5><i class="fal fa-percent mr-1"></i> <?php echo l('a-doc-discount-all'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <p class="text-muted"><?php echo l('a-doc-discount-all-hint'); ?></p>
        <p class="mb-3"><?php echo l('a-doc-licenses-in-force'); ?> <strong><?php echo (int)$count; ?></strong></p>
        <div class="form-group mb-0" style="max-width: 220px;">
            <label class="form-label"><?php echo l('a-lic-discount'); ?></label>
            <div class="input-group">
                <input type="number" step="0.01" min="0" max="100" class="form-control" name="discount" value="<?php echo esc($current); ?>" autofocus>
                <div class="input-group-append"><span class="input-group-text">%</span></div>
            </div>
        </div>
        <div id="msg_form_discount_all" class="mt-2"></div>
    </div>
    <div class="modal-footer">
        <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
        <input type="hidden" name="application_id" value="<?php echo (int)$application_id; ?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>
