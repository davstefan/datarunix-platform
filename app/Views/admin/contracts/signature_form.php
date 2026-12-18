<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/contracts/signature_ajax'); ?>" id="form_signature" enctype="multipart/form-data">
    <div class="modal-header">
        <h5><i class="fal fa-signature mr-1"></i> <?php echo $has ? l('a-sig-replace') : l('a-sig-upload'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <p class="text-muted"><?php echo l('a-sig-form-hint'); ?></p>
        <div class="form-group mb-0">
            <label class="form-label"><?php echo l('a-sig-file'); ?> <span class="text-danger">*</span></label>
            <input type="file" class="form-control-file required" name="file" accept="image/png,image/jpeg,.png,.jpg,.jpeg">
        </div>
        <div id="msg_form_signature" class="mt-2"></div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-upload"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>