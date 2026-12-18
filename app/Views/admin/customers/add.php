<form method="post" novalidate="" data-async-modal action="<?php echo site_url('admin/customers/addcustomer_ajax'); ?>" id="form_addcustomers">
    <div class="modal-header">
        <h5><?php echo l('a-add-customer'); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true"><i class="fal fa-times"></i></span>
        </button>
    </div>
    <div class="modal-body">

        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-customer-name'); ?> </label>
            <input type="text" class="form-control required" name="name" value="">
        </div>


        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-customer-email'); ?> </label>
            <input type="text" class="form-control required valid-email" name="email" value="">
        </div>
        <div class="col-md-12 mb-2">
            <label class="form-label"><?php echo l('a-language'); ?></label>

            <select class="form-control select2 load-select2" name="language" aria-hidden="true">
                <?php if (isset($languages) && !empty($languages)) : ?>
                    <?php foreach ($languages as $language) : ?>
                        <option value="<?php echo $language['code']; ?>" <?php echo (!empty($customer['language']) && $customer['language'] == $language['code']) ? 'selected' : ''; ?>>
                            <?php echo $language['name']; ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <div class="col-md-12 mb-3">
            <label class="form-label"><?php echo l('a-password'); ?> </label>
            <input type="password" class="form-control required" name="password" autocomplete="new-password">
        </div>

        <div class="col-md-6 mb-3">
            <label class="form-label"><?php echo l('a-customer-status'); ?> </label>
            <div class="frame-wrap">
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" id="customer_active_0" name="active" value="0">
                    <label class="custom-control-label" for="customer_active_0"><?php echo l('a-inactive'); ?></label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" class="custom-control-input" name="active" value="1" id="customer_active_1" checked>
                    <label class="custom-control-label" for="customer_active_1"><?php echo l('a-active'); ?></label>
                </div>
            </div>
        </div>

        <div id="msg_form_addcustomers"></div>

    </div>

    <div class="modal-footer">
        <input type="hidden" name="datatable_id" value="datatable_customers">
        <button type="button" class="btn btn-secondary" data-dismiss="modal"><?php echo l('a-cancel'); ?></button>
        <button type="submit" class="btn btn-primary"><i class="fal fa-save"></i> <?php echo l('a-simple-save'); ?></button>
    </div>
</form>