<script type="text/javascript">
    window.l = {};
    <?php foreach ($lang as $k => $v) {
        echo  "l['$v'] = '" . addslashes(l($v)) . "';";
    } ?>
</script>