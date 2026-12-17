<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <?php
            $title = get_setting('app_title');
            $title = ucwords("Login | " . l($title));
        ?>
        <title><?php echo $title;?></title>
        <meta name="description" content="Privacy">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, user-scalable=no, minimal-ui">
        <!-- Call App Mode on ios devices -->
        <meta name="apple-mobile-web-app-capable" content="yes" />
        <!-- Remove Tap Highlight on Windows Phone IE -->
        <meta name="msapplication-tap-highlight" content="no">

        <!-- base css -->
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/vendors.bundle.css'); ?>">
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/app.bundle.css'); ?>">
        <link  rel="stylesheet" media="screen, print" href="#">
        <link rel="stylesheet" media="screen, print" href="<?php echo site_url('assets/admin/css/skins/skin-master.css'); ?>">

        <!-- Place favicon.ico in the root directory -->
        <link rel="apple-touch-icon" sizes="180x180" href="<?php echo site_url('assets/admin/img/favicon/apple-touch-icon.png'); ?>">
        <link rel="icon" type="image/png" sizes="32x32" href="<?php echo site_url('assets/admin/img/favicon/favicon-32x32.png'); ?>">
        <link rel="mask-icon" href="<?php echo site_url('assets/admin/img/favicon/safari-pinned-tab.svg'); ?>" color="#5bbad5">

        <!-- base css -->
        <?php 
            $css_files = [
                'assets/admin/css/style.css'
            ];
            load_css($css_files);

            if(isset($custom_css) && is_array($custom_css) && count($custom_css) > 0) load_css($custom_css);
        ?>
        <!-- base js -->
        <script src="<?php echo site_url('assets/admin/js/vendors.bundle.js'); ?>"></script>
        <script src="<?php echo site_url('assets/admin/js/datagrid/datatables/datatables.bundle.js'); ?>"></script>
        
        <script>
          var BASE_URL = "<?php echo base_url();?>"
          var BASE_URL_ADMIN = "<?php echo base_url('admin');?>"
        </script>
        
    </head>
    <body>
    <?php if(!empty($langs)) { echo $langs; };?>
