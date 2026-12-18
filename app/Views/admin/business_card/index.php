<?php

/**
 * Electronic business card: scans, button clicks, sources, QR code generator, contacts received.
 * @var int $views_today, $views_7, $views_30, $views_total, $leads_new
 * @var array $daily  Y-m-d => views (30 days)
 * @var array $sources  [source, n, last]
 * @var array $actions  action => [total, month]
 * @var string $card_url, $card_url_en
 */
$max = max(1, max($daily));
?>
<main id="js-page-content" role="main" class="page-content">

    <div class="row">
        <!-- Numbers -->
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-card-menu'); ?></h2>
                    <div class="panel-toolbar">
                        <a class="btn btn-primary btn-sm" href="<?php echo esc($card_url); ?>" target="_blank" rel="noopener">
                            <i class="fal fa-external-link"></i> <?php echo l('a-card-open'); ?>
                        </a>
                    </div>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <div class="card-stats">
                            <?php foreach ([['a-card-today', $views_today], ['a-card-last-7', $views_7], ['a-card-scans-30', $views_30], ['a-card-total', $views_total]] as [$label, $n]) : ?>
                                <div class="card-stat">
                                    <div class="card-stat-n"><?php echo (int)$n; ?></div>
                                    <div class="card-stat-l"><?php echo l($label); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="card-chart-title"><?php echo l('a-card-scans-30'); ?></div>
                        <div class="card-chart">
                            <?php foreach ($daily as $day => $n) : ?>
                                <div class="card-bar" title="<?php echo date('d.m', strtotime($day)) . ': ' . (int)$n; ?>">
                                    <span style="height: <?php echo $n ? max(4, round($n / $max * 100)) : 0; ?>%"></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="card-chart-axis">
                            <span><?php echo date('d.m', strtotime(array_key_first($daily))); ?></span>
                            <span><?php echo date('d.m', strtotime(array_key_last($daily))); ?></span>
                        </div>

                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h5 class="card-subtitle"><?php echo l('a-card-actions'); ?></h5>
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th></th>
                                            <th class="text-right">30 <?php echo l('a-lic-days'); ?></th>
                                            <th class="text-right"><?php echo l('a-card-total'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($actions as $action => $n) : ?>
                                            <tr>
                                                <td><?php echo l('a-card-action-' . $action); ?></td>
                                                <td class="text-right"><?php echo (int)$n['month']; ?></td>
                                                <td class="text-right font-weight-bold"><?php echo (int)$n['total']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h5 class="card-subtitle"><?php echo l('a-card-sources'); ?></h5>
                                <?php if (!$sources) : ?>
                                    <p class="text-muted"><?php echo l('a-card-no-data'); ?></p>
                                <?php else : ?>
                                    <table class="table table-sm mb-0">
                                        <tbody>
                                            <?php foreach ($sources as $s) : ?>
                                                <tr>
                                                    <td><?php echo esc($s['source'] !== '' ? $s['source'] : l('a-card-source-direct')); ?></td>
                                                    <td class="text-muted small"><?php echo date('d.m.Y', strtotime($s['last'])); ?></td>
                                                    <td class="text-right font-weight-bold"><?php echo (int)$s['n']; ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- QR code -->
        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-card-qr'); ?></h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content" id="cardQr" data-url-ro="<?php echo esc($card_url, 'attr'); ?>" data-url-en="<?php echo esc($card_url_en, 'attr'); ?>">
                        <p class="text-muted small"><?php echo l('a-card-qr-hint'); ?></p>
                        <div class="form-row">
                            <div class="col-7 mb-2">
                                <label class="form-label"><?php echo l('a-card-qr-source'); ?></label>
                                <input type="text" class="form-control" id="cardQrSource" maxlength="40" placeholder="targ-2026">
                            </div>
                            <div class="col-5 mb-2">
                                <label class="form-label"><?php echo l('a-card-qr-lang'); ?></label>
                                <select class="form-control" id="cardQrLang">
                                    <option value="ro">RO</option>
                                    <option value="en">EN</option>
                                </select>
                            </div>
                        </div>
                        <small class="form-text text-muted mb-3"><?php echo l('a-card-qr-source-hint'); ?></small>
                        <div class="card-qr-box">
                            <div id="cardQrImage"></div>
                            <div class="card-qr-url" id="cardQrUrl"></div>
                        </div>
                        <div class="d-flex mt-3">
                            <button type="button" class="btn btn-primary btn-sm mr-2" id="cardQrPng"><i class="fal fa-download"></i> <?php echo l('a-card-qr-png'); ?></button>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="cardQrSvg"><i class="fal fa-vector-square"></i> <?php echo l('a-card-qr-svg'); ?></button>
                        </div>

                        <!-- the QR app on the phone's home screen -->
                        <hr class="my-4">
                        <h5 class="mb-1"><i class="fal fa-mobile-alt mr-1"></i> <?php echo l('a-card-app'); ?></h5>
                        <p class="text-muted small mb-3"><?php echo l('a-card-app-hint'); ?></p>
                        <div class="card-app">
                            <div id="cardAppQr" data-url="<?php echo esc($card_app_url, 'attr'); ?>"></div>
                            <div class="small">
                                <a href="<?php echo esc($card_app_url); ?>" target="_blank" rel="noopener" class="font-weight-bold"><?php echo l('a-card-app-open'); ?> <i class="fal fa-external-link"></i></a>
                                <div class="card-qr-url text-left"><?php echo esc($card_app_url); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contacts -->
    <div class="row">
        <div class="col-xl-12">
            <div class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-card-leads'); ?>
                        <?php if ($leads_new) : ?><span class="badge badge-warning ml-2"><?php echo (int)$leads_new; ?> <?php echo l('a-card-lead-new'); ?></span><?php endif; ?>
                    </h2>
                </div>
                <div class="panel-container show">
                    <div class="panel-content">
                        <table id="datatable_card_leads" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="8%" class="no-sort"></th>
                                    <th width="10%"><?php echo l('a-card-date'); ?></th>
                                    <th width="14%"><?php echo l('a-card-name'); ?></th>
                                    <th width="12%"><?php echo l('a-card-company'); ?></th>
                                    <th width="14%"><?php echo l('a-card-contact'); ?></th>
                                    <th width="10%"><?php echo l('a-card-interest'); ?></th>
                                    <th width="18%"><?php echo l('a-card-message'); ?></th>
                                    <th width="7%"><?php echo l('a-card-source'); ?></th>
                                    <th width="7%"><?php echo l('a-card-status'); ?></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div>