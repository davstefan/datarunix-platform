<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/sendemail_ajax'); ?>" id="form_senddocuments">
    <div class="modal-header">
        <h5><i class="fal fa-paper-plane mr-1"></i> <?php echo l('a-doc-send-email'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="form-group">
            <label class="form-label"><?php echo l('a-doc-send-to'); ?> <span class="text-danger">*</span></label>
            <input type="email" class="form-control required valid-email" name="email" value="<?php echo esc($email); ?>">
        </div>

        <div class="form-group">
            <label class="form-label"><?php echo l('a-doc-send-select'); ?></label>
            <?php foreach ($docs as $name => $doc) : ?>
                <div class="custom-control custom-checkbox mb-1">
                    <input type="checkbox" class="custom-control-input" id="send_doc_<?php echo (int)$doc['contract_id']; ?>"
                        name="documents[]" value="<?php echo (int)$doc['contract_id']; ?>" checked>
                    <label class="custom-control-label" for="send_doc_<?php echo (int)$doc['contract_id']; ?>">
                        <?php echo l($templates[$name]['label']); ?>
                        <span class="text-muted small">· <?php echo custom_date_format($doc['contract_date']); ?></span>
                        <?php if (!empty($doc['signed_file'])) : ?>
                            <span class="doc-state doc-state-signed ml-1"><?php echo l('a-doc-state-signed'); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($doc['sent_at'])) : ?>
                            <span class="text-muted small ml-1"><i class="fal fa-paper-plane"></i> <?php echo l('a-doc-sent'); ?> <?php echo custom_date_format(substr($doc['sent_at'], 0, 10)); ?></span>
                        <?php endif; ?>
                    </label>
                </div>
            <?php endforeach; ?>
            <div class="text-muted small mt-1"><?php echo l('a-doc-send-signed-note'); ?></div>
        </div>

        <div class="form-group mb-0">
            <label class="form-label"><?php echo l('a-doc-send-message'); ?></label>
            <textarea class="form-control" name="message" rows="3"></textarea>
        </div>

        <div id="msg_form_senddocuments" class="mt-2"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="customer_id" value="<?php echo (int)$customer_id; ?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-paper-plane"></i> <?php echo l('a-doc-send-button'); ?></button>
    </div>
</form>
