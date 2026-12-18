<?php echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
// $entries (Sitemaps::sitemap): ['ro' => url, 'en' => url, 'lastmod' => ['ro' => Y-m-d, 'en' => Y-m-d]]
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
  <?php foreach ($entries as $e) : ?>
    <?php foreach (['ro', 'en'] as $lang) : ?>
      <url>
        <loc><?= esc($e[$lang]) ?></loc>
        <lastmod><?= esc($e['lastmod'][$lang]) ?></lastmod>
        <xhtml:link rel="alternate" hreflang="ro" href="<?= esc($e['ro'], 'attr') ?>" />
        <xhtml:link rel="alternate" hreflang="en" href="<?= esc($e['en'], 'attr') ?>" />
        <xhtml:link rel="alternate" hreflang="x-default" href="<?= esc($e['ro'], 'attr') ?>" />
      </url>
    <?php endforeach; ?>
  <?php endforeach; ?>
</urlset>