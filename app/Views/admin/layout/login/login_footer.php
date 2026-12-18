<script src="<?php echo site_url('assets/admin/js/app.bundle.js'); ?>"></script>
<script src="<?php echo site_url('assets/admin/js/formplugins/select2/select2.bundle.js'); ?>"></script>
<?php
$js_files = [
    'assets/admin/js/app.js'
];

load_js($js_files);

if(isset($custom_js) && is_array($custom_js) && count($custom_js) > 0) load_js($custom_js);
?>      
    </body>
    <!-- END Body -->
</html>