<main id="js-page-content" role="main" class="page-content">
    <?php if (!empty($message)): ?>
        <div class="alert alert-info"><?php echo esc($message); ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-billing-title'); ?></h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <p class="text-muted small mb-3"><?php echo str_replace('{icon}', '<i class="fal fa-file-invoice"></i>', esc(l('a-billing-help'))); ?></p>
                        <table id="billing_table" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th><?php echo l('a-billing-col-proforma'); ?></th>
                                    <th><?php echo l('a-billing-col-customer'); ?></th>
                                    <th><?php echo l('a-billing-col-order'); ?></th>
                                    <th><?php echo l('a-billing-col-total'); ?></th>
                                    <th><?php echo l('a-billing-col-status'); ?></th>
                                    <th><?php echo l('a-billing-col-invoice'); ?></th>
                                    <th><?php echo l('a-billing-col-efactura'); ?></th>
                                    <th class="no-sort"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div id="panel-2" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-billing-efactura-title'); ?></h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <ul class="mb-3">
                            <li><?php echo l('a-billing-efactura-env'); ?>:
                                <strong><?php echo l($efactura['env'] === 'prod' ? 'a-billing-efactura-env-prod' : 'a-billing-efactura-env-test'); ?></strong>
                            </li>
                            <li><?php echo l('a-billing-efactura-auto'); ?>:
                                <strong><?php echo l($efactura['enabled'] ? 'a-billing-efactura-on' : 'a-billing-efactura-off'); ?></strong>
                                <?php if (!$efactura['configured']): ?><span class="text-muted"><?php echo l('a-billing-efactura-env-missing'); ?></span><?php endif; ?>
                            </li>
                            <li><?php echo l('a-billing-efactura-authorized'); ?>:
                                <strong><?php echo $efactura['authorized']
                                            ? esc(str_replace('{date}', date('d.m.Y H:i', strtotime((string)$efactura['authorized_at'])), l('a-billing-efactura-authorized-since')))
                                            : l('a-no'); ?></strong>
                            </li>
                        </ul>
                        <?php if ($efactura['configured'] && ($roles['invoices']['permission_w'] ?? 0) == 1): ?>
                            <a class="btn btn-sm btn-primary" href="<?php echo site_url('admin/billing/efacturaauthorize'); ?>">
                                <?php echo l($efactura['authorized'] ? 'a-billing-efactura-reauthorize' : 'a-billing-efactura-authorize'); ?>
                                <?php echo l('a-billing-efactura-cert-note'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div>