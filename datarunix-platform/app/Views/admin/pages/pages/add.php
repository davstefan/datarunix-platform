<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/pages/addpage_ajax'); ?>" id="form_addpages">
    <div class="modal-header">
        <h5><?php echo l('a-add-page'); ?></h5>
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
                                <label for="<?php echo 'add_' . $language['code'] . '_name'; ?>" class="form-label"><?php echo l('a-page-name'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                <input type="text" class="form-control slugify <?php echo ($i == 1) ? 'required' : ''; ?>" data-url="url-<?php echo $language['code']; ?>" id="<?php echo 'add_' . $language['code'] . '_name'; ?>" name="pages[<?php echo $language['code']; ?>][name]" value="">
                            </div>
                        </div>
                        <div class="form-row mt-3 mb-3">
                            <div class="col-md-12">
                                <label class="form-label"><?php echo l('a-page-category'); ?> </label>
                                <select class="form-control select2 load-select2" name="category_id" aria-hidden="true">
                                    <?php
                                    if (isset($categories[get_setting('app_language')]) && !empty($categories[get_setting('app_language')])) {
                                        echo '<option value=""> [none] </option>';
                                        foreach ($categories[get_setting('app_language')] as $category) : ?>
                                            <option value="<?php echo $category['category_id']; ?>">
                                                <?php echo (isset($category['name'])) ? $category['name'] : ''; ?>
                                            </option>
                                    <?php endforeach;
                                    } else {
                                        echo '<option value="">' . l('a-add-category-first') . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'edit' . $language['code'] . l('a-page-description'); ?>" class="form-label"><?php echo l('a-page-description'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                <div class="form-row">
                                    <div class="col-md-12">
                                        <textarea class="ckeditor" id="description_<?php echo $language['code']; ?>" name="pages[<?php echo $language['code']; ?>][description]" value=""></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'add_' . $language['code'] . '_additional_info'; ?>" class="form-label"> <?php echo l('a-additional-info'); ?> </label>
                                <input type="text" class="form-control" id="<?php echo 'add_' . $language['code'] . '_additional_info'; ?>" name="pages[<?php echo $language['code']; ?>][additional_info]">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-3">
                                <label for="<?php echo 'add_' . $language['code'] . '_meta_url'; ?>" class="form-label"> <?php echo l('a-meta-url'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                <input type="text" class="form-control url-<?php echo $language['code']; ?>" id="<?php echo 'add_' . $language['code'] . '_meta_url'; ?>" name="pages[<?php echo $language['code']; ?>][url]">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'add_' . $language['code'] . '_meta_title'; ?>" class="form-label"> <?php echo l('a-meta-title'); ?> </label>
                                <input type="text" class="form-control" id="<?php echo 'add_' . $language['code'] . '_meta_title'; ?>" name="pages[<?php echo $language['code']; ?>][meta_title]">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-12 mb-2">
                                <label for="<?php echo 'add_' . $language['code'] . '_meta_description'; ?>" class="form-label"><?php echo l('a-meta-description'); ?> </label>
                                <input type="text" class="form-control" id="<?php echo 'add_' . $language['code'] . '_meta_description'; ?>" name="pages[<?php echo $language['code']; ?>][meta_description]" value="">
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
                <label class="form-label"><?php echo l('a-page-file'); ?></label>
                <div class="custom-file">
                    <input type="file" class="form-control-file" name="img">
                </div>
            </div>


            <div class="col-md-6 mb-3">
                <label class="form-label"><?php echo l('a-status'); ?> </label>
                <div class="frame-wrap">
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" id="addpage_active_0" value="0">
                        <label class="custom-control-label" for="addpage_active_0"><?php echo l('a-inactive'); ?></label>
                    </div>
                    <div class="custom-control custom-radio custom-control-inline">
                        <input type="radio" class="custom-control-input" name="active" value="1" id="addpage_active_1" checked>
                        <label class="custom-control-label" for="addpage_active_1"><?php echo l('a-active'); ?></label>
                    </div>
                </div>
            </div>
        </div>

        <div id="msg_form_addpages"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_pages">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>