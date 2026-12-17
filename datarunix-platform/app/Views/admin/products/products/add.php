<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/products/addproduct_ajax'); ?>" id="form_addproduct">
    <div class="modal-header">
        <h5><?php echo l('a-add-product'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">
        <ul class="nav nav-tabs justify-content-center" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#p-1" role="tab"><?php echo l('a-multiple-details'); ?></a></li>

        </ul>

        <div class="tab-content p-3">

            <div class="tab-pane fade mt-3 show active" id="p-1" role="tabpanel">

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
                                    <div class="col-md-5 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_name'; ?>" class="form-label"><?php echo l('a-product-name'); ?> <?php echo ($i == 1) ? '<span class="text-danger">*</span>' : ''; ?></label>
                                        <input type="text" class="form-control form-control-sm slugify <?php echo ($i == 1) ? 'required' : ''; ?>" data-url="url-<?php echo $language['code']; ?>" id="<?php echo 'add_' . $language['code'] . '_name'; ?>" name="products[<?php echo $language['code']; ?>][name]" autocomplete="off" value="">
                                    </div>

                                    <div class="col-md-3 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_url'; ?>" class="form-label"> <?php echo l('a-product-url'); ?> </label>
                                        <input type="text" class="form-control form-control-sm url-<?php echo $language['code']; ?>" id="<?php echo 'add_' . $language['code'] . '_url'; ?>" name="products[<?php echo $language['code']; ?>][url]">
                                    </div>

                                    <div class="col-md-2 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_price'; ?>" class="form-label"> <?php echo l('a-product-price-ron'); ?> </label>
                                        <input type="text" class="form-control form-control-sm " id="<?php echo 'add_' . $language['code'] . '_price'; ?>" name="products[<?php echo $language['code']; ?>][price]">
                                    </div>

                                    <div class="col-md-2 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_unit_of_measure'; ?>" class="form-label"> <?php echo l('a-product-unit-measure'); ?> </label>
                                        <input type="text" class="form-control form-control-sm " id="<?php echo 'add_' . $language['code'] . '_unit_of_measure'; ?>" name="products[<?php echo $language['code']; ?>][unit_of_measure]">
                                    </div>

                                </div>

                                <div class="form-row">
                                    <div class="col-md-12 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_highlights'; ?>" class="form-label"> <?php echo l('a-product-highlights'); ?> </label>
                                        <input type="text" class="form-control form-control-sm " id="<?php echo 'add_' . $language['code'] . '_highlights'; ?>" name="products[<?php echo $language['code']; ?>][highlights]">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-12 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_recommended_for'; ?>" class="form-label"> <?php echo l('a-product-recommended-for'); ?> </label>
                                        <input type="text" class="form-control form-control-sm " id="<?php echo 'add_' . $language['code'] . '_recommended_for'; ?>" name="products[<?php echo $language['code']; ?>][recommended_for]">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-12 mb-3 mt-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_additional_info'; ?>" class="form-label"> <?php echo l('a-product-additional-info'); ?> </label>
                                        <input type="text" class="form-control form-control-sm " id="<?php echo 'add_' . $language['code'] . '_additional_info'; ?>" name="products[<?php echo $language['code']; ?>][additional_info]">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="col-md-12 mb-2">
                                        <label for="<?php echo 'edit' . $language['code'] . l('a-product-short-description'); ?>" class="form-label"><?php echo l('a-product-short-description'); ?> </label>
                                        <div class="form-row">
                                            <div class="col-md-12">
                                                <textarea class="form-control" id="<?php echo 'edit' . $language['code'] . l('a-product-short-description'); ?>" name="products[<?php echo $language['code']; ?>][short_description]" value=""></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="col-md-12 mb-2">
                                        <label for="<?php echo 'edit' . $language['code'] . l('a-product-description'); ?>" class="form-label"><?php echo l('a-product-description'); ?> </label>
                                        <div class="form-row">
                                            <div class="col-md-12">
                                                <textarea class="ckeditor" id="<?php echo 'edit' . $language['code'] . l('a-product-description'); ?>" name="products[<?php echo $language['code']; ?>][description]" value=""></textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                                <div class="form-row">
                                    <div class="col-md-12 mb-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_meta_title'; ?>" class="form-label"> <?php echo l('a-product-meta-title'); ?> </label>
                                        <input type="text" class="form-control form-control-sm" id="<?php echo 'add_' . $language['code'] . '_meta_title'; ?>" name="products[<?php echo $language['code']; ?>][meta_title]">
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-12 mb-2">
                                        <label for="<?php echo 'add_' . $language['code'] . '_meta_description'; ?>" class="form-label"><?php echo l('a-product-meta-description'); ?> </label>
                                        <input type="text" class="form-control form-control-sm" id="<?php echo 'add_' . $language['code'] . '_meta_description'; ?>" name="products[<?php echo $language['code']; ?>][meta_description]" value="">
                                    </div>
                                </div>



                            </div>
                    <?php
                            $i++;
                        endforeach;
                    endif;
                    ?>

                </div>

                <div class="form-row pt-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label"> <?php echo l('a-select-application'); ?> <span class="text-danger">*</span></label>
                        <select class="form-control select2 applications_select required-select2" name="application_id" aria-hidden="true">
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label><?php echo l('a-storage-quota'); ?> <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" class="form-control required" name="storage_quota_gb" placeholder="ex: 5.00 (gol = nelimitat)">
                        <small class="form-text text-muted">Limita de spatiu pentru backup (in GB). Lasati gol pentru nelimitat.</small>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label><?php echo l('a-product-price-eur'); ?></label>
                        <input type="number" step="0.01" min="0" class="form-control" name="price_eur" value="">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label><?php echo l('a-product-price-usd'); ?></label>
                        <input type="number" step="0.01" min="0" class="form-control" name="price_usd" value="">
                    </div>

                </div>

                <div class="form-row mt-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label"><?php echo l('a-product-image'); ?></label>
                        <div class="custom-file">
                            <input type="file" class="form-control-file" name="img">
                        </div>
                    </div>

                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label"><?php echo l('a-status'); ?> </label>
                    <div class="frame-wrap">
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" id="product_inactive_0" name="active" value="0">
                            <label class="custom-control-label" for="product_inactive_0"><?php echo l('a-inactive'); ?></label>
                        </div>
                        <div class="custom-control custom-radio custom-control-inline">
                            <input type="radio" class="custom-control-input" name="active" value="1" id="product_active_1" checked>
                            <label class="custom-control-label" for="product_active_1"><?php echo l('a-active'); ?></label>
                        </div>
                    </div>
                </div>

                <div class="form-group">

                </div>

            </div>




        </div>


        <div id="msg_form_addproduct"></div>
    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_products">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>