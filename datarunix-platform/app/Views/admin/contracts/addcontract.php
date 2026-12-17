<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/addcontract_ajax'); ?>" id="form_addcontract" enctype="multipart/form-data">
    <div class="modal-header">
        <h5><?php echo l('a-upload-document'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="form-row">
            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-doc-type'); ?> <span class="text-danger">*</span></label>
                <select class="form-control" name="contract_type" id="doc_type_select">
                    <?php foreach ($types as $type) : ?>
                        <option value="<?php echo $type; ?>" <?php echo $type === 'invoice' ? 'selected' : ''; ?>><?php echo l('a-' . $type); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-doc-date'); ?></label>
                <input type="text" class="form-control startdate" name="contract_date" value="<?php echo date('Y-m-d'); ?>" aria-label="date">
            </div>
        </div>

        <div class="form-row pt-2">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-doc-name'); ?> <span class="text-danger">*</span></label>
                <input type="text" class="form-control required" name="name" value="">
            </div>
        </div>

        <div class="form-row pt-2" id="doc_contract_fields" style="display: none;">
            <?php if (count($applications) > 1) : ?>
                <div class="col-md-6 mb-2">
                    <label class="form-label"><?php echo l('a-doc-application'); ?></label>
                    <select class="form-control" name="application_id">
                        <?php foreach ($applications as $app) : ?>
                            <option value="<?php echo (int)$app['application_id']; ?>"><?php echo esc($app['application_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php elseif (count($applications) === 1) : ?>
                <input type="hidden" name="application_id" value="<?php echo (int)$applications[0]['application_id']; ?>">
            <?php endif; ?>
            <div class="col-md-6 mb-2" id="doc_parent_wrapper" style="display: none;">
                <label class="form-label"><?php echo l('a-parent-contract'); ?></label>
                <select class="form-control" name="parent_contract_id">
                    <option value=""><?php echo l('a-none'); ?></option>
                    <?php foreach ($parent_contracts as $pc) : ?>
                        <option value="<?php echo (int)$pc['contract_id']; ?>"><?php echo esc(trim(($pc['contract_number'] ?? '') . ' - ' . $pc['name'], ' -')); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if (count($languages) > 1) : ?>
            <div class="form-row pt-2">
                <div class="col-md-6 mb-2">
                    <label class="form-label"><?php echo l('a-language'); ?></label>
                    <select class="form-control" name="language">
                        <?php foreach ($languages as $language) : ?>
                            <option value="<?php echo esc($language['code'] ?? $language['language'] ?? ''); ?>" <?php echo (($language['code'] ?? $language['language'] ?? '') === ($customer['language'] ?? 'ro')) ? 'selected' : ''; ?>>
                                <?php echo esc($language['name'] ?? $language['code'] ?? ''); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-row pt-2">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-doc-file-required'); ?> <span class="text-danger">*</span></label>
                <input type="file" class="form-control-file required" name="file">
            </div>
        </div>

        <div class="form-row pt-2">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-notes'); ?></label>
                <textarea class="form-control" name="notes" rows="2"></textarea>
            </div>
        </div>

        <div id="msg_form_addcontract"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="customer_id" value="<?php echo (int)$customer['customer_id']; ?>">
        <input type="hidden" name="active" value="1">
        <input type="hidden" name="datatable_id" value="datatable_customer_contract">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>

<script>
    $(function() {
        // contract / annex: linked to an application (and an annex to its contract)
        function docTypeFields() {
            var type = $('#doc_type_select').val();
            $('#doc_contract_fields').toggle(type === 'contract' || type === 'annex');
            $('#doc_parent_wrapper').toggle(type === 'annex');
        }
        $('#doc_type_select').on('change', docTypeFields);
        docTypeFields();
    });
</script>
