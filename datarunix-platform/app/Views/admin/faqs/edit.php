<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/faqs/editfaq_ajax'); ?>" id="form_editfaqs">
    <div class="modal-header">
        <h5><?php echo l('a-edit-faq'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">


        <ul class="nav nav-pills" role="tablist">
            <?php
            if (is_array($languages) && count($languages) > 1) :
                $i = 1;
                foreach ($languages as $language) :
            ?>
                    <li class="nav-item"><a class="nav-link <?php echo ($i == 1) ? 'active' : ''; ?>" data-toggle="tab" href="#nav-<?php echo $language['code']; ?>"><?php echo l('a-language-' . $language['code']); ?></a></li>
            <?php
                    $i++;
                endforeach;
            endif;
            ?>
        </ul>

        <div class="tab-content py-3">
            <?php
            if (is_array($languages) && count($languages) > 0) :
                $i = 1;
                foreach ($languages as $language) :
            ?>
                    <div class="tab-pane fade <?php echo ($i == 1) ? 'active show' : ''; ?>" id="nav-<?php echo $language['code']; ?>" role="tabpanel">

                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'add_' . $language['code'] . '_title'; ?>" class="form-label"><?php echo l('a-faq-title'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                <input type="text" class="form-control slugify <?php echo ($i == 1) ? 'required' : ''; ?>" data-url="url-<?php echo $language['code']; ?>" id="<?php echo 'add_' . $language['code'] . '_title'; ?>" name="faqs[<?php echo $language['code']; ?>][title]" value="<?php echo (isset($parse_info[$language['code']]['title'])) ? $parse_info[$language['code']]['title'] : ''; ?>">
                            </div>
                        </div>


                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'edit' . $language['code'] . l('a-faq-description'); ?>" class="form-label"><?php echo l('a-faq-description'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                <div class="form-row">
                                    <div class="col-md-12">
                                        <textarea class="ckeditor" id="description_<?php echo $language['code']; ?>" name="faqs[<?php echo $language['code']; ?>][description]"><?php echo (isset($parse_info[$language['code']]['description'])) ? $parse_info[$language['code']]['description'] : ''; ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>


                    </div>
            <?php
                    $i++;
                endforeach;
            endif;
            ?>
        </div>

        <div class="form-row">
            <div class="col-md-6 mb-3">
                <label class="form-label" for="faq_category"><?php echo l('a-faq-category'); ?></label>
                <select class="form-control" name="category" id="faq_category">
                    <option value="">-</option>
                    <?php for ($c = 1; $c <= 5; $c++) : ?>
                        <option value="<?php echo $c; ?>" <?php echo (int)($faq['category'] ?? 0) === $c ? 'selected' : ''; ?>><?php echo esc(l('f-faq-cat-' . $c)); ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label d-block">&nbsp;</label>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" name="show_home" value="1" id="faq_show_home" <?php echo !empty($faq['show_home']) ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="faq_show_home"><?php echo l('a-faq-show-home'); ?></label>
                </div>
            </div>
        </div>

        <div class="form-row">

            <div class="col-md-6 mb-3">
                <label class="form-label"><?php echo l('a-position'); ?> </label>
                <input type="text" class="form-control" name="position" value="<?php echo $faq['position']; ?>">
            </div>

            <div class="col-md-6 mb-10">
                <label class="form-label"><?php echo l('a-status'); ?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" id="addfaq_active_0" value="0" <?php echo ($faq['active'] == 0) ? 'checked' : ''; ?>>
                        <label class="custom-control-label" for="addfaq_active_0"><?php echo l('a-inactive'); ?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="addfaq_active_1" <?php echo ($faq['active'] == 1) ? 'checked' : ''; ?>>
                        <label class="custom-control-label" for="addfaq_active_1"><?php echo l('a-active'); ?></label>
                    </div>
                </div>
            </div>
        </div>
        <div id="msg_form_editfaqs"></div>

        <div class="modal-footer">
            <input type="hidden" name="datatable_id" value="datatable_faqs">
            <input type="hidden" name="faq_id" value="<?php echo $faq['faq_id']; ?>">
            <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
            <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
        </div>
</form>