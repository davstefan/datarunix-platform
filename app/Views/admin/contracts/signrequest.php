<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/signrequest_ajax'); ?>" id="form_signrequest">
    <div class="modal-header">
        <h5><i class="fal fa-file-signature mr-1"></i> <?php echo l('a-sign-request'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <p class="text-muted"><?php echo str_replace('{days}', (string)(int)$days, l('a-sign-request-hint')); ?></p>

        <div class="form-group">
            <label class="form-label"><?php echo l('a-doc-send-to'); ?> <span class="text-danger">*</span></label>
            <input type="email" class="form-control required valid-email" name="email" value="<?php echo esc($email); ?>">
            <small class="form-text text-muted"><?php echo l('a-sign-request-email-hint'); ?></small>
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo l('a-sign-request-documents'); ?></label>
            <?php if (!empty($old_versions)) : ?>
                <div class="alert alert-warning py-2">
                    <?php echo str_replace('{documents}', '<strong>' . esc(implode(', ', $old_versions)) . '</strong>', l('a-sign-request-old-versions')); ?>
                </div>
            <?php elseif (!$docs) : ?>
                <div class="alert alert-info py-2 mb-0"><?php echo l('a-sign-request-nothing'); ?></div>
            <?php endif; ?>
            <?php foreach ($docs as $name => $doc) : ?>
                <div class="custom-control custom-checkbox mb-1">
                    <input type="checkbox" class="custom-control-input" id="sign_doc_<?php echo (int)$doc['contract_id']; ?>"
                        name="documents[]" value="<?php echo (int)$doc['contract_id']; ?>" checked>
                    <label class="custom-control-label" for="sign_doc_<?php echo (int)$doc['contract_id']; ?>">
                        <?php echo l($templates[$name]['label']); ?>
                        <span class="text-muted small">· <?php echo custom_date_format($doc['contract_date']); ?></span>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="form-group mb-0">
            <label class="form-label"><?php echo l('a-doc-send-message'); ?></label>
            <textarea class="form-control" name="message" rows="3"></textarea>
        </div>

        <div id="msg_form_signrequest" class="mt-2"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
        <input type="hidden" name="application_id" value="<?php echo (int)$application_id; ?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary" <?php echo $docs ? '' : 'disabled'; ?>><i class="fal fa-paper-plane"></i> <?php echo l('a-doc-send-button'); ?></button>
    </div>
</form>