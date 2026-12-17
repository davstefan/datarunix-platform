<main id="js-page-content" role="main" class="page-content">

    
    <div class="row">
        <div class="col-xl-12">
            <div id="panel-1" class="panel">
                <div class="panel-hdr">
                    <h2><?php echo l('a-dictionary');?></h2>
                    <div class="panel-toolbar">
                        <button class="<?php echo ($roles['settings_tab_1']['permission_a'] == 0) ? 'd-none' : '';?> btn btn-primary btn-sm inputs-modal-clean btn-modal-remote" data-remote="<?php echo site_url('admin/settings/adddictionary');?>" data-target="#modal-remote" data-toggle="modal"><i class="fal fa-plus-circle"></i> <?php echo l('a-add-dictionary');?></button>
                    </div>
                </div>

                <div class="panel-container show">
                    <div class="panel-content">
                        <!-- datatable start -->
                        <table id="datatable_dictionaries" class="table table-striped table-bordered table-configuration w-100" cellspacing="0">
                            <thead>
                                <tr>
                                    <th width="5%"></th>
                                    <th class="hasinput" width="25%">
                                        <input id="col_search_1" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" type="text">
                                    </th>
                                    <?php $width_per_language = (95 - 25) / count($languages); /** calculate width / nr lang */ ?>
                                    <?php foreach($languages as $key => $language): ?>
                                        <th class="hasinput" width="<?php echo $width_per_language; ?>%">
                                            <input type="text" id="col_search_<?php echo $key; ?>" class="form-control form-control-sm" placeholder="<?php echo l('a-filter');?>" />
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <th width="5%" data-hide="phone,tablet" class="no-sort"></th>
                                    <th width="25%"><?php echo l('a-dictionary-parameter');?></th>
                                    <?php foreach($languages as $language): ?>
                                        <th width="<?php echo $width_per_language; ?>%"><?php echo l('a-dictionary-' . $language['file']); ?></th>
                                    <?php endforeach; ?>
              			        </tr>
                            </thead>
                            <tbody>
                                
                            </tbody>
                        </table>
                        <!-- datatable end -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<!-- this overlay is activated only when mobile menu is triggered -->
<div class="page-content-overlay" data-action="toggle" data-class="mobile-nav-on"></div> <!-- END Page Content -->

