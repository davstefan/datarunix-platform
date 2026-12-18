<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/uploadsigned_ajax'); ?>" id="form_uploadsigned" enctype="multipart/form-data">
    <div class="modal-header">
        <h5><?php echo l('a-upload-signed'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <p class="mb-3"><strong><?php echo esc($contract['name'] ?? ''); ?></strong><br>
            <span class="text-muted"><?php echo !empty($contract['contract_date']) ? custom_date_format($contract['contract_date']) : ''; ?></span>
        </p>

        <?php if (!empty($contract['signed_file'])) : ?>
            <div class="alert alert-info py-2"><?php echo l('a-doc-signed-replace'); ?></div>
        <?php endif; ?>

        <div class="form-row">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-doc-signed-file'); ?> <span class="text-danger">*</span></label>
                <input type="file" class="form-control-file required" name="file" accept="application/pdf,.pdf">
            </div>
        </div>

        <div id="msg_form_uploadsigned"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="contract_id" value="<?php echo (int)($contract['contract_id'] ?? 0); ?>">
        <input type="hidden" name="datatable_id" value="datatable_customer_contract">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-upload"></i> <?php echo l('a-upload-signed'); ?></button>
    </div>
</form>
