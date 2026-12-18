                </div><!-- END Page Content Wrapper -->
            </div><!-- END Page Inner -->
        </div><!-- END Page Wrapper -->
        
        <?php echo view('admin/layout/modal_remote'); ?>

        <script src="<?php echo site_url('assets/admin/js/app.bundle.js'); ?>"></script>
        <script src="<?php echo site_url('assets/admin/js/formplugins/select2/select2.bundle.js'); ?>"></script>
        <script src="<?php echo site_url('assets/admin/js/formplugins/ckeditor/ckeditor.js');?>"></script>
        <script src="<?php echo site_url('assets/admin/js/formplugins/slugify/slugify.js');?>"></script>
        
        <?php

        if(isset($custom_js) && is_array($custom_js) && count($custom_js) > 0) load_js($custom_js);

        $js_files = [
            'assets/admin/js/app.js'
        ];

        load_js($js_files);

        ?>      
    </body>
    <!-- END Body -->
</html>