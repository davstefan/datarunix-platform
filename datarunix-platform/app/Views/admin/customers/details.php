<main id="js-page-content" role="main" class="page-content">

    <div class="row">

        <div class="col-xl-8">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-customers-informations'); ?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['customers_tab_1']['permission_w'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote mr-1" data-remote="<?php echo site_url('admin/customers/edit/' . $customer['customer_id']); ?>" data-target="#modal-remote" data-reload_internal_page="1" data-toggle="modal"><i class="fal fa-edit"></i> <?php echo l('a-edit-customer'); ?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <div class="no-space">
                            <h2> <i class="fal fa-user"></i> <?php echo ucwords($customer['name']); ?> </h2>
                            <p class="p-custom"><i class="fal fa-envelope"></i>&nbsp; <strong><?php echo l('a-customer-email') ?></strong>: <?php echo $customer['email']; ?></p>
                            <p class="p-custom"><i class="fal fa-calendar"></i>&nbsp; <?php echo l('a-customer-date') ?>: <?php echo (null !== $customer['record_insert_date']) ? custom_datetime($customer['record_insert_date']) : ''; ?></p>
                            <p class="p-custom"><i class="fal fa-check"></i>&nbsp; <?php echo l('a-orders-completed'); ?>: <?php echo $customerinfo['total_completed_orders']; ?></p>
                            <p class="p-custom"><i class="fal fa-power-off"></i>&nbsp; <?php echo l('a-orders-canceled'); ?>: <?php echo $customerinfo['total_closed_orders']; ?></p>
                            <p class="p-custom"><i class="fal fa-euro-sign"></i>&nbsp; <?php echo l('a-order-total'); ?>: <?php echo (!empty($customerinfo['total_price_orders'])) ? '<span class="strong">' . $customerinfo['total_price_orders'] . ' ' . get_setting('app_currency') . '</span>' : ''; ?></p>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-customers-adddresses'); ?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <div class="row mb-3">
                            <div class="col-xl-8">
                                <h5>
                                    <i class="fal fa-file-pdf"></i> <?php echo l('a-billing-list'); ?>
                                </h5>
                            </div>
                            <div class="col-xl-4">
                                <a class="<?php echo ($roles['customers_tab_1']['permission_w'] == 0) ? 'd-none' : ''; ?> btn-modal-remote" data-remote="<?php echo site_url('admin/customers/addbillingaddress/' . $customer['customer_id']); ?>" data-target="#modal-remote" data-toggle="modal" data-reload_internal_page="1">
                                    <button class="btn btn-primary btn-sm float-right"><i class="fal fa-plus"></i> <?php echo l('a-simple-add'); ?></button>
                                </a>
                            </div>
                        </div>
                        <?php
                        foreach ($billing_addresses as $billing_address) : ?>
                            <div class="lists mb-3">
                                <?php echo '<a href="#" class="btn-modal-remote ' . (($roles['customers_tab_1']['permission_w'] == 0) ? 'class="hidden"' : '') . '" data-remote="' . site_url('admin/customers/editbillingaddress/' . $billing_address['billing_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-simple-edit') . '" style="color:#e5bc62;"><i class="fal fa-edit"></i></a>&nbsp;
                            <a class=" delete_item ' . (($roles['customers_tab_1']['permission_d'] == 0) ? 'class="hidden"' : '') . '" data-url="' . site_url('admin/customers/deletebillingaddress') . '" data-item_id="' . $billing_address['billing_id'] . '" style="color:#fc077a;"><i class="fal fa-trash-alt"></i></a>&nbsp;'; ?>
                                <?php echo $billing_address['billing_address_concatenate']; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="border-top my-3"></div>


                        <div class="row mb-3">

                            <div class="col-xl-8">
                                <h5>
                                    <i class="fal fa-file-pdf"></i> <?php echo l('a-shipping-list'); ?>
                                </h5>
                            </div>
                            <div class="col-xl-4">
                                <a class="<?php echo ($roles['customers_tab_1']['permission_w'] == 0) ? 'd-none' : ''; ?> btn-modal-remote" data-remote="<?php echo site_url('admin/customers/addshippingaddress/' . $customer['customer_id']); ?>" data-target="#modal-remote" data-toggle="modal" data-reload_internal_page="1">
                                    <button class="btn btn-primary btn-sm float-right"><i class="fal fa-plus"></i> <?php echo l('a-simple-add'); ?></button>
                                </a>
                            </div>
                        </div>
                        <?php
                        foreach ($shipping_addresses as $shipping_address) : ?>
                            <div class="lists mb-2">
                                <?php echo '<a href="#" class="btn-modal-remote ' . (($roles['customers_tab_1']['permission_w'] == 0) ? 'class="hidden"' : '') . '" data-remote="' . site_url('admin/customers/editshippingaddress/' . $shipping_address['shipping_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-simple-edit') . '" style="color:#e5bc62;"><i class="fal fa-edit"></i></a>&nbsp;
                            <a href="#" class="delete_item ' . (($roles['customers_tab_1']['permission_d'] == 0) ? 'class="hidden"' : '') . '" data-url="' . site_url('admin/customers/deleteshippingaddress') . '" data-item_id="' . $shipping_address['shipping_id'] . '" style="color:#fc077a;"><i class="fal fa-trash-alt"></i></a>&nbsp;'; ?>
                                <?php echo $shipping_address['shipping_address_concatenate']; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="border-top my-3"></div>

                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row">
        <div class="col-xl-12">

            <ul class="nav nav-tabs nav-tabs-clean" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="tab" href="#tab_orders" role="tab" aria-controls="tab_orders" aria-selected="true">
                        <?php echo l('a-list-orders'); ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#tab_files" role="tab" aria-controls="tab_files" aria-selected="false">
                        <?php echo l('a-list-files'); ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="tab" href="#tab_apps_keys" role="tab" aria-controls="tab_apps_keys" aria-selected="false">
                        <?php echo l('a-applications'); ?>
                    </a>
                </li>
            </ul>

            <div class="tab-content p-3 border border-top-0">

                <!-- ORDERS -->
                <div class="tab-pane fade show active" id="tab_orders" role="tabpanel">
                    <div id="panel-orders" class="panel mb-0">
                        <div class="panel-hdr">
                            <h2><?php echo l('a-list-orders'); ?></h2>
                        </div>
                        <div class="panel-container show">
                            <div class="panel-content">
                                <table id="datatable_customer_order" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th width="5%"></th>

                                            <?php if (count($languages) > 1) { ?>
                                                <th width="5%"></th>
                                            <?php } ?>

                                            <th class="hasinput" width="10%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_1_o" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="10%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_2_o" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="25%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_3_o" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="20%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_4_o" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="10%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_5_o" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th width="10%"></th>
                                            <th width="10%"></th>
                                        </tr>
                                        <tr>
                                            <th width="5%" data-hide="phone,tablet" class="no-sort"></th>

                                            <?php if (count($languages) > 1) { ?>
                                                <th width="5%"><?php echo l('a-language'); ?></th>
                                            <?php } ?>

                                            <th width="10%"><?php echo l('a-order'); ?></th>
                                            <th width="7%"><?php echo l('a-order-payment-method'); ?></th>
                                            <th width="20%"><?php echo l('a-customer-name'); ?></th>
                                            <th width="20%"><?php echo l('a-customer-email'); ?></th>
                                            <th width="10%"><?php echo l('a-order-price'); ?></th>
                                            <th width="7%"><?php echo l('a-order-date'); ?></th>
                                            <th width="7%"><?php echo l('a-status'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DOCUMENTS: contract package (per application) + every document of the customer -->
                <div class="tab-pane fade" id="tab_files" role="tabpanel">

                    <!-- the provider's signature + stamp, put on the generated documents -->
                    <div class="doc-signature-holder" data-url="<?php echo site_url('admin/contracts/signature'); ?>"></div>

                    <?php if (empty($doc_applications)) : ?>
                        <div class="alert alert-info"><?php echo l('a-doc-no-applications'); ?></div>
                    <?php else : ?>
                        <?php foreach ($doc_applications as $docApp) : ?>
                            <div class="doc-package-title">
                                <i class="fal fa-file-contract mr-1"></i> <?php echo l('a-doc-package'); ?> — <?php echo esc($docApp['application_name'] ?? ''); ?>
                            </div>
                            <div class="doc-package-holder" data-url="<?php echo site_url('admin/contracts/package/' . $customer['customer_id'] . '/' . (int)$docApp['application_id']); ?>">
                                <div class="text-center text-muted py-4"><i class="fal fa-spinner fa-spin fa-2x"></i></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <div class="panel mb-0">
                        <div class="panel-hdr">
                            <h2><?php echo l('a-doc-all-documents'); ?></h2>
                            <div class="panel-toolbar">
                                <button class="<?php echo (($roles['contracts']['permission_a'] ?? 0) == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote mr-1" data-remote="<?php echo site_url('admin/contracts/addcontract/' . $customer['customer_id']); ?>" data-target="#modal-remote" data-toggle="modal">
                                    <i class="fal fa-upload"></i> <?php echo l('a-upload-document'); ?>
                                </button>
                            </div>
                        </div>

                        <div class="panel-container show">
                            <div class="panel-content">
                                <table id="datatable_customer_contract" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th width="12%"></th>
                                            <th width="10%"></th>
                                            <th class="hasinput" width="28%">
                                                <input class="form-control form-control-sm" type="text" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="10%">
                                                <input class="form-control form-control-sm" type="text" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th width="10%"></th>
                                            <th width="10%"></th>
                                            <th width="12%"></th>
                                            <th width="8%"></th>
                                        </tr>
                                        <tr>
                                            <th width="12%" data-hide="phone,tablet" class="no-sort"></th>
                                            <th width="10%"><?php echo l('a-doc-type'); ?></th>
                                            <th width="28%"><?php echo l('a-doc-name'); ?></th>
                                            <th width="10%"><?php echo l('a-contract-number'); ?></th>
                                            <th width="10%"><?php echo l('a-doc-application'); ?></th>
                                            <th width="10%"><?php echo l('a-doc-date'); ?></th>
                                            <th width="12%"><?php echo l('a-doc-state'); ?></th>
                                            <th width="8%"><?php echo l('a-status'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- APPLICATIONS (licenses) -->
                <div class="tab-pane fade" id="tab_apps_keys" role="tabpanel">
                    <div id="panel-apps-keys" class="panel mb-5">
                        <div class="panel-hdr">
                            <h2><?php echo l('a-customers-applications'); ?></h2>
                            <div class="panel-toolbar">

                                <button class="<?php echo ($roles['applications']['permission_a'] == 0) ? 'd-none' : ''; ?> btn btn-primary btn-sm btn-modal-remote mr-1" data-remote="<?php echo site_url('admin/customers/addcustomerapplications/' . $customer['customer_id']); ?>" data-target="#modal-remote" data-toggle="modal">
                                    <i class="fal fa-plus-circle"></i> <?php echo l('a-add-application'); ?>
                                </button>
                            </div>
                        </div>

                        <div class="panel-container show">
                            <div class="panel-content">
                                <table id="datatable_customer_application" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th width="8%"></th>

                                            <th class="hasinput" width="8%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_1_a" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="14%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_2_a" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="8%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_3_a" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th class="hasinput" width="8%">
                                                <input class="form-control form-control-sm" type="text" id="col_search_4_a" placeholder="<?php echo l('a-filter'); ?>" />
                                            </th>
                                            <th width="8%"></th>
                                            <th width="8%"></th>
                                            <th width="5%"></th>
                                            <th width="6%"></th>
                                            <th width="8%"></th>
                                            <th width="8%"></th>
                                            <th width="8%"></th>

                                        </tr>
                                        <tr>
                                            <th width="8%" data-hide="phone,tablet" class="no-sort"></th>
                                            <th width="8%"><?php echo l('a-application-name'); ?></th>
                                            <th width="14%"><?php echo l('a-product-name'); ?></th>
                                            <th width="8%"><?php echo l('a-username'); ?></th>
                                            <th width="8%"><?php echo l('a-storage-mode'); ?></th>
                                            <th width="8%"><?php echo l('a-start-date'); ?></th>
                                            <th width="8%"><?php echo l('a-end-date'); ?></th>
                                            <th width="5%"><?php echo l('a-unlimited'); ?></th>
                                            <th width="6%"><?php echo l('a-days-left'); ?></th>
                                            <th width="8%"><?php echo l('a-last-backup'); ?></th>
                                            <th width="8%"><?php echo l('a-license-status'); ?></th>
                                            <th width="8%"><?php echo l('a-status'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>





            </div>
        </div>
    </div>


</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->

<script>
    $(document).ready(function() {

        /** Customer Order  */

        $(document).on('change', 'select', function() {
            if ($(this).attr('name') == 'select_language') {
                customerordertable.draw();
            }
        });

        var customerordertable = $('#datatable_customer_order').DataTable({
            "sDom": "<'row'<'col-xs-12 col-sm-6'f><'col-xs-12 col-sm-6 d-flex flex-row-reverse'l>>" +
                "t" +
                "<'row'<'col-sm-6 col-xs-12'i><'col-xs-12 col-sm-6'p>>",
            "oTableTools": {
                "aButtons": [],
            },
            responsive: true,
            pagingType: 'first_last_numbers',
            "fnInitComplete": function() {
                select_language = '<select class="form-control" name="select_language">';
                select_language += '<option></option>';
                all_languages.forEach(function(language) {
                    if (typeof language.code !== 'undefined') {
                        select_language += '<option value="' + language.code + '">' + l['a-language-' + language.code] + '</option>';
                    }
                });
                select_language += '</select>';
                $('#datatable_customer_order thead > tr').eq(0).find('th').eq(1).append(select_language);
            },
            "iDisplayLength": 25,
            "lengthMenu": [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "All"]
            ],
            "autoWidth": true,

            "aaSorting": [
                [0, "desc"]
            ],
            "aoColumnDefs": [{
                "bSortable": false,
                "aTargets": ["no-sort"]
            }],
            "bProcessing": true,
            "bServerSide": true,
            "sAjaxSource": BASE_URL + "/admin/customers/customersorder_server_side/<?php echo $customer['customer_id'] ?>",
            "fnServerParams": function(aoData) {
                select_language_val = $('select[name="select_language"] option:selected').val();
                aoData.push({
                    "name": "select_language",
                    "value": select_language_val
                }, );
            }
        });

        // Apply the filter
        $("#datatable_customer_order thead th input[type=text]").on('keyup', function() {
            customerordertable
                .column($(this).parent().index() + ':visible')
                .search(this.value)
                .draw();
        });

        //APPLICATIONS DATATABLE

        $(document).on('change', 'select', function() {
            if (
                $(this).attr('name') === 'select_unlimited' ||
                $(this).attr('name') === 'select_license_status'
            ) {
                customerapplicationtable.draw();
            }
        });


        var customerapplicationtable = $('#datatable_customer_application').DataTable({
            "sDom": "<'row'<'col-xs-12 col-sm-6'f><'col-xs-12 col-sm-6 d-flex flex-row-reverse'l>>" +
                "t" +
                "<'row'<'col-sm-6 col-xs-12'i><'col-xs-12 col-sm-6'p>>",
            "oTableTools": {
                "aButtons": [],
            },
            responsive: true,
            pagingType: 'first_last_numbers',
            "fnInitComplete": function() {
                // unlimited
                select_unlimited = '<select class="form-control" name="select_unlimited">';
                select_unlimited += '<option value=""></option>';
                select_unlimited += '<option value="1">' + l['a-yes'] + '</option>';
                select_unlimited += '<option value="0">' + l['a-no'] + '</option>';
                select_unlimited += '</select>';

                // license status
                select_license_status = '<select class="form-control" name="select_license_status">';
                select_license_status += '<option value=""></option>';
                select_license_status += '<option value="valid">' + l['a-valid'] + '</option>';
                select_license_status += '<option value="warning">' + l['a-warning'] + '</option>';
                select_license_status += '<option value="expired">' + l['a-expired'] + '</option>';
                select_license_status += '<option value="trial">' + l['a-license-type-trial'] + '</option>';
                select_license_status += '</select>';
                $('#datatable_customer_application thead > tr').eq(0).find('th').eq(7).append(select_unlimited);
                $('#datatable_customer_application thead > tr').eq(0).find('th').eq(10).append(select_license_status);
            },
            "iDisplayLength": 25,
            "lengthMenu": [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "All"]
            ],
            "autoWidth": true,

            "aaSorting": [
                [0, "desc"]
            ],
            "aoColumnDefs": [{
                "bSortable": false,
                "aTargets": ["no-sort"]
            }],
            "bProcessing": true,
            "bServerSide": true,
            "sAjaxSource": BASE_URL + "/admin/customers/customersapplication_server_side/<?php echo $customer['customer_id'] ?>",
            "fnServerParams": function(aoData) {
                select_unlimited_val = $('select[name="select_unlimited"] option:selected').val();
                select_license_status_val = $('select[name="select_license_status"] option:selected').val();
                aoData.push({
                    "name": "select_unlimited",
                    "value": select_unlimited_val
                }, {
                    "name": "select_license_status",
                    "value": select_license_status_val
                }, );
            }
        });

        // Apply the filter
        $("#datatable_customer_application thead th input[type=text]").on('keyup', function() {
            customerapplicationtable
                .column($(this).parent().index() + ':visible')
                .search(this.value)
                .draw();
        });



        //DOCUMENTS DATATABLE (generated + uploaded)

        var customercontracttable = $('#datatable_customer_contract').DataTable({
            "sDom": "<'row'<'col-xs-12 col-sm-6'f><'col-xs-12 col-sm-6 d-flex flex-row-reverse'l>>" +
                "t" +
                "<'row'<'col-sm-6 col-xs-12'i><'col-xs-12 col-sm-6'p>>",
            "oTableTools": {
                "aButtons": [],
            },
            responsive: true,
            pagingType: 'first_last_numbers',
            "iDisplayLength": 25,
            "lengthMenu": [
                [10, 25, 50, 100, -1],
                [10, 25, 50, 100, "All"]
            ],
            "autoWidth": true,

            "aaSorting": [
                [0, "desc"]
            ],
            "aoColumnDefs": [{
                "bSortable": false,
                "aTargets": ["no-sort"]
            }],
            "bProcessing": true,
            "bServerSide": true,
            "sAjaxSource": BASE_URL + "/admin/contracts/contracts_server_side/<?php echo $customer['customer_id'] ?>"
        });

        // Apply the filter
        $("#datatable_customer_contract thead th input[type=text]").on('keyup', function() {
            customercontracttable
                .column($(this).parent().index() + ':visible')
                .search(this.value)
                .draw();
        });

        // Dialogs of the Documents tab, all in one format: centred, a big icon, the text, centred buttons.
        // docDialog({icon, color, message, buttons}) / docConfirm(message, confirmLabel, danger, onYes)
        function docDialog(o) {
            bootbox.dialog({
                message: '<div class="doc-result"><i class="fal ' + o.icon + ' ' + o.color + '"></i><div>' + o.message + '</div></div>',
                centerVertical: true,
                backdrop: true,
                onEscape: true,
                className: 'doc-result-modal',
                buttons: o.buttons
            });
        }

        function docConfirm(message, confirmLabel, danger, onYes) {
            docDialog({
                icon: danger ? 'fa-exclamation-triangle' : 'fa-question-circle',
                color: danger ? 'text-danger' : 'text-primary',
                message: message,
                buttons: {
                    cancel: {
                        label: l['a-cancel'],
                        className: 'btn-outline-secondary'
                    },
                    confirm: {
                        label: confirmLabel,
                        className: danger ? 'btn-danger' : 'btn-primary',
                        callback: onYes
                    }
                }
            });
        }

        // Contract package cards: reloaded whenever the documents list changes (generate, signed copy, delete...)
        function loadDocPackages() {
            $('.doc-package-holder, .doc-signature-holder').each(function() {
                $(this).load($(this).data('url'));
            });
        }
        customercontracttable.on('draw', loadDocPackages);

        // cancel the open online signing request (its link stops working)
        $(document).on('click', '.doc-sign-cancel', function() {
            var $btn = $(this);
            docConfirm(l['a-sign-request-cancel-confirm'], l['a-sign-request-cancel'], true, function() {
                $.post($btn.data('url'), {
                    item_id: $btn.data('item_id')
                }, loadDocPackages, 'json');
            });
        });

        // provider signature: on / off, delete
        $(document).on('change', '.doc-signature-toggle', function() {
            $.post($(this).data('url'), {
                on: this.checked ? 1 : 0
            }, function(r) {
                if (r.status !== 'success') docDialog({
                    icon: 'fa-exclamation-triangle',
                    color: 'text-warning',
                    message: r.message || l['a-error'],
                    buttons: {
                        ok: {
                            label: 'OK',
                            className: 'btn-primary'
                        }
                    }
                });
                loadDocPackages();
            }, 'json');
        });
        $(document).on('click', '.doc-signature-delete', function() {
            var url = $(this).data('url');
            docConfirm(l['a-sig-delete-confirm'], '<i class="fal fa-trash-alt"></i> ' + l['a-simple-delete'], true, function() {
                $.post(url, {}, loadDocPackages, 'json');
            });
        });

        // Generate one document / the whole package (PDF), then open it or say what is next
        $(document).on('click', '.doc-generate, .doc-generate-package', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var html = $btn.html();
            $('.doc-generate, .doc-generate-package').prop('disabled', true);
            $btn.html('<i class="fal fa-spinner fa-spin"></i> ' + l['a-doc-generating']);

            // result window: centred, an icon, the message and what to do next
            var docResult = function(ok, message, viewUrl) {
                var buttons = {};
                if (viewUrl) {
                    buttons.open = {
                        label: '<i class="fal fa-file-pdf"></i> PDF',
                        className: 'btn-primary',
                        callback: function() {
                            window.open(viewUrl, '_blank');
                        }
                    };
                }
                buttons.ok = {
                    label: 'OK',
                    className: viewUrl ? 'btn-outline-secondary' : 'btn-primary'
                };
                docDialog({
                    icon: ok ? 'fa-check-circle' : 'fa-exclamation-triangle',
                    color: ok ? 'text-success' : 'text-warning',
                    message: message,
                    buttons: buttons
                });
            };

            $.getJSON($btn.data('url'), function(response) {
                docResult(!!response.success, response.message || l['a-error'], response.success ? response.view_url : null);
            }).fail(function() {
                docResult(false, l['a-error'], null);
            }).always(function() {
                $btn.html(html);
                customercontracttable.draw(false); // reloads the package cards too
            });
        });


        $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
            if (typeof customerordertable !== 'undefined') {
                customerordertable.columns.adjust().responsive.recalc();
            }
            if (typeof customerfiletable !== 'undefined') {
                customerfiletable.columns.adjust().responsive.recalc();
            }
            if (typeof customerapplicationtable !== 'undefined') {
                customerapplicationtable.columns.adjust().responsive.recalc();
            }
            if (typeof customercontracttable !== 'undefined') {
                customercontracttable.columns.adjust().responsive.recalc();
            }
        });

    });
</script>