<main id="js-page-content" role="main" class="page-content">

    <?php if (isset($alert) && isset($msg)) : ?>
        <div class="alert <?php echo $alert; ?> alert-dismissible alert-custom fade show" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true"><i class="fal fa-times"></i></span>
            </button>
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-xl-8">
            <div id="panel-1" class="panel">
                <div class="panel-content p-2">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tab_direction-1" role="tab" aria-selected="true">Home</a></li>
                        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tab_direction-2" role="tab" aria-selected="false">Profile</a></li>
                    </ul>
                    <div class="tab-content p-3">
                        <div class="tab-pane fade active show" id="tab_direction-1" role="tabpanel">

                            <div class="card-body">
                                <div class="row">
                                    <div class="col-xl-6">
                                        <ul class="list-inline" id="sparks">
                                            <li class="list-inline-item pr-2 border-right">
                                                <h5> <?php echo strtoupper(l('a-order-products')); ?> <span class="txt-color-blue"><?php echo $order['order_products_total']; ?> <?php echo get_setting('app_currency'); ?></span></h5>
                                            </li>
                                            <li class="list-inline-item pr-2 border-right">
                                                <h5> <?php echo strtoupper(l('a-order-shipping')); ?> <span class="txt-color-blue"> <i class="fal fa-car-alt"></i>&nbsp; <?php echo ($order['order_shipping_cost']) ? $order['order_shipping_cost'] : '0'; ?> <?php echo get_setting('app_currency'); ?></span></h5>
                                            </li>
                                            <li class="list-inline-item pr-2 border-right">
                                                <h5> <?php echo strtoupper(l('a-order-no-products')); ?> <span class="txt-color-blue"> <i class="fal fa-shopping-cart"></i>&nbsp; <?php echo $order['total_products']; ?></span></h5>
                                            </li>
                                            <?php if (!empty($order['total_price_discount'])) : ?>
                                                <li class="list-inline-item pr-2">
                                                    <h5><?php echo strtoupper(l('a-order-discount')); ?><span class="txt-color-blue"><i class="fal fa-shopping-cart"></i>&nbsp;<?php echo $order['total_price_discount'] . ' ' . get_setting('app_currency'); ?></span></h5>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                    <div class="col-xl-6">
                                        <ul class="list-inline" id="sparks">

                                            <li class="list-inline-item pr-2 pl-1 float-right">
                                                <h5> <?php echo strtoupper(l('a-payment-method')); ?> <span class="txt-color-blue"><?php echo $order['payment_method_name']; ?> </span></h5>
                                            </li>
                                            <li class="list-inline-item pr-2 pl-1 float-right border-right">
                                                <h5> <?php echo strtoupper(l('a-status')); ?></h5>
                                                <p class="mt-3"><span class="<?php echo $order['status_class']; ?>"><?php echo $order['status_name']; ?> </span></p>
                                            </li>
                                            <li class="list-inline-item pr-2 float-right border-right">
                                                <h5> <?php echo strtoupper(l('a-order')); ?> <span class="txt-color-blue"><?php echo '#' . $order['order_head_id']; ?> </span></h5>
                                            </li>

                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-success btn-sm dropdown-toggle waves-effect waves-themed mr-2" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo l('a-order-change-status'); ?></button>
                                    <div class="dropdown-menu" style="">
                                        <?php foreach ($order_statuses as $order_status) : ?>
                                            <a class="dropdown-item dropdown-custom" href="<?php echo site_url('admin/orders/updatestatus/' . $order['order_head_id'] . '/' . $order_status['status_id'] . '/2'); ?>"><?php echo $order_status['name']; ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>


                                <?php if (isset($order['invoice_head_id']) && $order['invoice_head_id'] > 0) : ?>
                                    <a class="ml-auto" href="<?php echo site_url('admin/orders/createinvoicepdf/' . $order['invoice_head_id']); ?>" target="_blank">
                                        <button class="btn btn-success btn-sm mr-2 float-right"><i class="fal fa-file-pdf"> </i> <?php echo l('a-invoice'); ?></button>
                                    </a>
                                <?php endif; ?>

                                <a class="ml-auto" href="<?php echo site_url('admin/orders/createinvoiceproformapdf/' . $order['order_head_id']); ?>" target="_blank">
                                    <button class="btn btn-primary btn-sm mr-2 float-right"><i class="fal fa-file-invoice"> </i> <?php echo l('a-invoice-proforma'); ?></button>
                                </a>
                            </div>

                            <div class="card-body mh300">
                                <div class="frame-wrap table-responsive-lg">

                                    <table class="table table-bordered table-hover table-striped m-0">
                                        <thead class="thead-themed">
                                            <tr>
                                                <th><?php echo l('a-order-status'); ?></th>
                                                <th><?php echo l('a-order-user'); ?></th>
                                                <th><?php echo l('a-order-date'); ?></td>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($status_logs as $status_log) : ?>
                                                <tr>
                                                    <td><?php echo $status_log['status_name']; ?></td>
                                                    <td><?php echo $status_log['displayname']; ?></td>
                                                    <td><?php echo (array_key_exists('record_insert_date', $status_log) && null !== $status_log['record_insert_date']) ? custom_datetime($status_log['record_insert_date']) : ''; ?></td>

                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                        <div class="tab-pane fade" id="tab_direction-2" role="tabpanel">
                            <div class="no-space">
                                <h2> <i class="fal fa-user"></i>&nbsp; <a href="<?php echo site_url('admin/customers/details/' . $customerinfo['customer_id']); ?>"><?php echo $customerinfo['name']; ?></a> </h2>
                                <p class="p-custom"><i class="fal fa-envelope"></i>&nbsp; <strong><?php echo l('a-customer-email') ?></strong>: <a href="mailto:<?php echo $customerinfo['email']; ?>"><?php echo $customerinfo['email']; ?></a></p>
                                <p class="p-custom"><i class="fal fa-calendar"></i>&nbsp; <strong><?php echo l('a-customer-date') ?></strong>: <?php echo (null !== $customerinfo['record_insert_date']) ? custom_datetime($customerinfo['record_insert_date']) : ''; ?></p>
                                <p class="p-custom"><i class="fal fa-check"></i>&nbsp; <strong><?php echo l('a-orders-completed'); ?></strong>: <?php echo $customerinfo['total_completed_orders']; ?></p>
                                <p class="p-custom"><i class="fal fa-power-off"></i>&nbsp; <strong><?php echo l('a-orders-canceled'); ?></strong>: <?php echo $customerinfo['total_closed_orders']; ?></p>
                                <p class="p-custom"><i class="fal fa-euro-sign"></i>&nbsp; <strong><?php echo l('a-order-total'); ?></strong>: <?php echo (!empty($customerinfo['total_price_orders'])) ? '<span class="strong">' . $customerinfo['total_price_orders'] . ' ' . get_setting('app_currency') . '</span>' : ''; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-order-adddresses'); ?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <div class="row">
                            <div class="col-xl-12">
                                <h5>
                                    <i class="fal fa-file-invoice-dollar"></i> <?php echo l('a-billing-list'); ?>
                                </h5>
                            </div>
                        </div>

                        <div class="lists">
                            <?php echo $order['billing_address_concatenate']; ?>
                        </div>

                        <div class="border-top my-3"></div>


                        <!-- <div class="row">
                            <div class="col-xl-8">
                                <h5>
                                    <i class="fal fa-address-card"></i> <?php echo l('a-shipping-list'); ?>
                                </h5>
                            </div>
                        </div>
                        <div class="lists mb-3">
                            <?php echo $order['shipping_address_concatenate']; ?>
                        </div> -->

                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-list-orders'); ?></h2>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">

                        <table class="table table-bordered table-striped table-condensed">
                            <thead>
                                <tr>
                                    <th width="5%"><?php echo l('a-order-product-code'); ?></th>
                                    <th width="40%"><?php echo l('a-order-product'); ?></th>
                                    <th width="10%"><?php echo l('a-product-supplier'); ?></th>
                                    <th width="5%"><?php echo l('a-order-quantity'); ?></th>
                                    <th width="10%"><?php echo l('a-order-acquisition_price'); ?></th>
                                    <th width="10%"><?php echo l('a-order-unit-price'); ?></th>
                                    <th width="10%"><?php echo l('a-order-total-price'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders_rows as $order_row) : ?>
                                    <tr>
                                        <td><?php echo (!empty($order_row['code'])) ? $order_row['code'] : ''; ?></td>
                                        <td><?php echo $order_row['order_row_name']; ?></td>
                                        <td><?php echo $order_row['supplier_name']; ?></td>
                                        <td class="center product_qty"><?php echo $order_row['order_row_quantity']; ?></td>
                                        <td class="center"><?php echo $order_row['order_row_acquisition_price']; ?></td>
                                        <td class="center"><?php echo $order_row['order_row_unit_price']; ?></td>
                                        <td class="center"><?php echo $order_row['order_row_total_with_vat']; ?></td>

                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th></th>
                                    <th><strong><?php echo l('a-order-total-price'); ?></strong></th>
                                    <td><strong><?php echo number_format_custom($order['order_head_total_with_vat']); ?> <?php echo $order['order_currency']; ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>


</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->