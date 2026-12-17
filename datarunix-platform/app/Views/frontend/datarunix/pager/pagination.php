<?php

/**
 * Site pagination (Config\Pager 'pagination'): $pager->makeLinks($page, $perPage, $total, 'pagination').
 * Page 1 links to the clean URL (no ?page=1); texts from the dictionary (f-pager-*); styles .pgn in site.css.
 *
 * @var \CodeIgniter\Pager\PagerRenderer $pager
 */
$pager->setSurroundCount(2);
?>
<nav class="pgn" aria-label="<?= esc(l('f-pager-label'), 'attr') ?>">
    <?php if ($pager->hasPreviousPage()) : ?>
        <a class="pgn-nav" href="<?= esc(getlinkpagination($pager->getPreviousPage()), 'attr') ?>" rel="prev">&larr; <?= l('f-pager-prev') ?></a>
    <?php endif; ?>
    <?php foreach ($pager->links() as $link) : ?>
        <?php if ($link['active']) : ?>
            <span aria-current="page"><?= (int) $link['title'] ?></span>
        <?php else : ?>
            <a href="<?= esc(getlinkpagination($link['uri']), 'attr') ?>" aria-label="<?= esc(l('f-pager-page') . ' ' . (int) $link['title'], 'attr') ?>"><?= (int) $link['title'] ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($pager->hasNextPage()) : ?>
        <a class="pgn-nav" href="<?= esc(getlinkpagination($pager->getNextPage()), 'attr') ?>" rel="next"><?= l('f-pager-next') ?> &rarr;</a>
    <?php endif; ?>
</nav>