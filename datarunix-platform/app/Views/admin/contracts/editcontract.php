<?php $generated = !empty($contract['template']); ?>
<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/editcontract_ajax'); ?>" id="form_editcontract" enctype="multipart/form-data">
    <div class="modal-header">
        <h5><?php echo l('a-doc-edit'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="form-row">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-doc-name'); ?> <span class="text-danger">*</span></label>
                <input type="text" class="form-control required" name="name" value="<?php echo esc($contract['name'] ?? ''); ?>">
            </div>
        </div>

        <?php if (!empty($contract['contract_number'])) : ?>
            <div class="form-row pt-2">
                <div class="col-md-12 mb-2">
                    <label class="form-label"><?php echo l('a-contract-number'); ?>:</label>
                    <p class="mb-0"><code><?php echo esc($contract['contract_number']); ?></code></p>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-row pt-2">
            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-doc-type'); ?></label>
                <?php if ($generated) : ?>
                    <p class="mb-0"><?php echo l('a-' . $contract['contract_type']); ?></p>
                <?php else : ?>
                    <select class="form-control" name="contract_type" id="edit_doc_type_select">
                        <?php foreach ($types as $type) : ?>
                            <option value="<?php echo $type; ?>" <?php echo ($contract['contract_type'] === $type) ? 'selected' : ''; ?>><?php echo l('a-' . $type); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>
            <div class="col-md-6 mb-2">
                <label class="form-label"><?php echo l('a-doc-date'); ?></label>
                <input type="text" class="form-control startdate" name="contract_date" value="<?php echo !empty($contract['contract_date']) ? date('Y-m-d', strtotime($contract['contract_date'])) : ''; ?>" aria-label="date">
            </div>
        </div>

        <?php if (!$generated) : ?>
            <div class="form-row pt-2" id="edit_doc_parent_wrapper" style="<?php echo ($contract['contract_type'] === 'annex') ? '' : 'display: none;'; ?>">
                <div class="col-md-12 mb-2">
                    <label class="form-label"><?php echo l('a-parent-contract'); ?></label>
                    <select class="form-control" name="parent_contract_id">
                        <option value=""><?php echo l('a-none'); ?></option>
                        <?php foreach ($parent_contracts as $pc) : ?>
                            <option value="<?php echo (int)$pc['contract_id']; ?>" <?php echo (!empty($contract['parent_contract_id']) && $contract['parent_contract_id'] == $pc['contract_id']) ? 'selected' : ''; ?>>
                                <?php echo esc(trim(($pc['contract_number'] ?? '') . ' - ' . $pc['name'], ' -')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if (count($languages) > 1) : ?>
                <div class="form-row pt-2">
                    <div class="col-md-6 mb-2">
                        <label class="form-label"><?php echo l('a-language'); ?></label>
                        <select class="form-control" name="language">
                            <option value=""></option>
                            <?php foreach ($languages as $language) : $code = $language['code'] ?? $language['language'] ?? ''; ?>
                                <option value="<?php echo esc($code); ?>" <?php echo ($code === ($contract['language'] ?? '')) ? 'selected' : ''; ?>><?php echo esc($language['name'] ?? $code); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            <?php endif; ?>

            <div class="form-row pt-2">
                <div class="col-md-12 mb-2">
                    <label class="form-label"><?php echo l('a-file'); ?></label>
                    <input type="file" class="form-control-file" name="file">
                    <?php if (!empty($contract['file'])) : ?>
                        <small class="form-text text-muted"><?php echo l('a-current-file'); ?>: <strong><?php echo esc($contract['file']); ?></strong></small>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="form-row pt-2">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-notes'); ?></label>
                <textarea class="form-control" name="notes" rows="2"><?php echo esc($contract['notes'] ?? ''); ?></textarea>
            </div>
        </div>

        <div class="form-row pt-2">
            <div class="col-md-12 mb-2">
                <label class="form-label"><?php echo l('a-status'); ?></label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" id="edit_contract_active_0" name="active" value="0" <?php echo ($contract['active'] == 0) ? 'checked' : ''; ?>>
                        <label class="custom-control-label" for="edit_contract_active_0"><?php echo l('a-inactive'); ?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="edit_contract_active_1" <?php echo ($contract['active'] == 1) ? 'checked' : ''; ?>>
                        <label class="custom-control-label" for="edit_contract_active_1"><?php echo l('a-active'); ?></label>
                    </div>
                </div>
            </div>
        </div>

        <div id="msg_form_editcontract"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="contract_id" value="<?php echo (int)$contract['contract_id']; ?>">
        <input type="hidden" name="datatable_id" value="datatable_customer_contract">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>

<script>
    $(function() {
        $('#edit_doc_type_select').on('change', function() {
            $('#edit_doc_parent_wrapper').toggle($(this).val() === 'annex');
        });
    });
</script>
