<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/settings/editdictionary_ajax');?>" id="form_editdictionary">
    <div class="modal-header">
        <h5><?php echo l('a-edit-dictionary');?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <div class="form-group">
            <label for="<?php echo 'edit'.l('dictionary-parameter');?>" class="form-label"><?php echo l('a-dictionary-parameter');?> <span class="text-danger">*</span></label>
            <input type="text" readonly id="<?php echo 'edit'.l('dictionary-parameter');?>" name="dictionar[parameter]" class="form-control required" value="<?php echo $dictionary['parameter'];?>">
        </div>

        <?php foreach($languages as $language): ?>
            <div class="form-group">
                <label for="<?php echo 'edit'.l('dictionary-' . $language['file']);?>" class="form-label">
                    <?php echo l('a-dictionary-' . $language['file']);?>
                    <?php if ($language['code'] == 'ro'): ?><span class="text-danger">*</span><?php endif; ?>
                </label>
                <input type="text" class="form-control <?php echo ($language['code'] == 'ro') ? 'required' : '';?>" id="<?php echo 'edit'.l('dictionary-' . $language['file']);?>" name="dictionar[<?php echo $language['file']; ?>]" value="<?php echo isset($dictionary[$language['file']]) ? $dictionary[$language['file']] : ''; ?>">
            </div>
        <?php endforeach; ?>
        
        <div id="msg_form_editdictionary"></div>
    
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_dictionaries">
        <input type="hidden" name="dictionar[dictionar_id]" value="<?php echo $dictionary['dictionar_id'];?>">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel');?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save');?></button>
    </div>
</form>