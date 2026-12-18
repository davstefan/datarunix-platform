<?php
// Blocks of an issue (learn/lang/{lang}.php => 'articles'.N.'sections'.i.'blocks'): shared by the web page and the print view.
// Vars: $blocks, $lang ('ro'|'en'), $web (true = web page: links of "next" blocks). Plain strings are escaped; the few fields
// that carry markup (<b>, <br>) come from the theme's own lang file, as everywhere in the learn section.
$e = static fn ($s) => esc((string) $s);
$colors = ['red', 'navy', 'blue', 'teal', 'amber', 'grey'];
$col = static fn ($c) => in_array($c, ['red', 'navy', 'blue', 'teal', 'amber', 'grey', 'unknown'], true) ? $c : 'navy';
$icons = [
    'pc'    => '<rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/>',
    'disk'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="11" r="3.5"/><path d="M8 18h2"/>',
    'cloud' => '<path d="M7 18h10a4 4 0 0 0 .6-7.96A6 6 0 0 0 6.2 9.2 4.5 4.5 0 0 0 7 18z"/><path d="M12 11v5M10 14l2 2 2-2"/>',
];
foreach ($blocks as $b) :
    switch ($b['type']) :
        case 'bars': ?>
<div class="ia-card ia-chart<?= ($b['variant'] ?? '') === 'dur' ? ' ia-dur' : '' ?>">
 <h3><?= $e($b['title']) ?></h3>
 <?php if (!empty($b['sub'])) : ?><div class="ia-sub"><?= $e($b['sub']) ?></div><?php endif; ?>
 <?php foreach ($b['rows'] as $r) : ?>
 <div class="ia-bar-row">
  <div class="ia-bar-label"><b><?= $e($r[0]) ?></b><span><?= $e($r[1]) ?></span></div>
  <div class="ia-bar-track"><div class="ia-bar ia-c-<?= $col($r[4]) ?>" style="width:<?= (float) $r[2] ?>%"><?= $e($r[3]) ?></div></div>
 </div>
 <?php endforeach; ?>
</div>
<?php break;
        case 'pair': ?>
<div class="ia-two">
 <?php foreach ($b['items'] as $it) : ?>
 <div class="ia-card ia-box">
  <h3><?= $e($it['title']) ?></h3>
  <div class="ia-big"><?= $e($it['big']) ?> <small><?= $e($it['small']) ?></small></div>
  <?php if ($it['kind'] === 'donut') : $pct = max(0, min(100, (float) $it['pct'])); ?>
  <div class="ia-donut-wrap">
   <svg width="96" height="96" viewBox="0 0 42 42" role="img" aria-label="<?= esc($it['aria'], 'attr') ?>">
    <circle cx="21" cy="21" r="15.9" fill="none" stroke="#E6EAF2" stroke-width="6"/>
    <circle cx="21" cy="21" r="15.9" fill="none" stroke="#2A9BB0" stroke-width="6" stroke-dasharray="<?= $pct ?> <?= 100 - $pct ?>" stroke-dashoffset="25"/>
    <text x="21" y="23.5" text-anchor="middle" font-size="8" font-weight="800" fill="#0E1A3A" font-family="Inter, Arial, sans-serif"><?= $e($it['label']) ?></text>
   </svg>
   <p><?= $e($it['text']) ?></p>
  </div>
  <?php else : ?>
  <div class="ia-icons" role="img" aria-label="<?= esc($it['aria'], 'attr') ?>">
   <?php foreach ($it['groups'] as $g) : for ($i = 0; $i < (int) $g[0]; $i++) : ?><i class="ia-c-<?= $col($g[1]) ?>"></i><?php endfor; endforeach; ?>
  </div>
  <div class="ia-legend"><?php foreach ($it['groups'] as $g) : ?><em class="ia-c-<?= $col($g[1]) ?>"><?= $e($g[2]) ?></em><?php endforeach; ?></div>
  <p><?= $e($it['text']) ?></p>
  <?php endif; ?>
 </div>
 <?php endforeach; ?>
</div>
<?php break;
        case 'stack': ?>
<div class="ia-card ia-y26">
 <span class="ia-tag"><?= $e($b['tag']) ?></span>
 <h3><?= $e($b['title']) ?></h3>
 <div class="ia-stack" role="img" aria-label="<?= esc($b['aria'], 'attr') ?>">
  <?php foreach ($b['segments'] as $s) : ?><div class="ia-c-<?= $col($s[1]) ?>" style="width:<?= (float) $s[0] ?>%"><?= (int) $s[0] ?>%</div><?php endforeach; ?>
 </div>
 <div class="ia-stack-legend" style="grid-template-columns:<?= implode(' ', array_map(static fn ($s) => (float) $s[0] . 'fr', $b['segments'])) ?>">
  <?php foreach ($b['segments'] as $s) : ?><div><?= $s[2] ?></div><?php endforeach; ?>
 </div>
 <p><?= $e($b['text']) ?></p>
</div>
<?php break;
        case 'steps': ?>
<div class="ia-card ia-timeline">
 <h3><?= $e($b['title']) ?></h3>
 <ol class="ia-steps">
  <?php foreach ($b['items'] as $s) : ?><li class="ia-step"><div class="ia-dot"><?= $e($s[0]) ?></div><b><?= $e($s[1]) ?></b><span><?= $e($s[2]) ?></span></li><?php endforeach; ?>
 </ol>
 <div class="ia-loss"><div class="ia-amt"><?= $e($b['loss'][0]) ?></div><p><?= $e($b['loss'][1]) ?></p></div>
</div>
<?php break;
        case 'todo': ?>
<div class="ia-card ia-todo">
 <h3><?= $e($b['title']) ?></h3>
 <ol>
  <?php foreach ($b['items'] as $i => $it) : ?>
  <li><div class="ia-check"><?= $i + 1 ?></div><div><b><?= $e($it[0]) ?><?php foreach (($it[2] ?? []) as $tag) : ?><em class="ia-ex"><?= $e($tag) ?></em><?php endforeach; ?></b><span><?= $e($it[1]) ?></span></div></li>
  <?php endforeach; ?>
 </ol>
</div>
<?php break;
        case 'ask': ?>
<p class="ia-ask"><?= $e($b['text']) ?></p>
<?php break;
        case 'next':
            if ($web && empty($b['link'])) { break; } // teaser of an issue not published yet: only in the PDF
            $nextUrl = ($web && !empty($b['link']) && isset(\App\Controllers\Frontend\Learn::SLUGS[$b['link']])) ? \App\Controllers\Frontend\Learn::url($b['link'], $lang) : ''; ?>
<div class="ia-next"><div class="ia-lbl"><?= $e($ui['next_issue']) ?></div><p><?php if ($nextUrl !== '') : ?><a href="<?= esc($nextUrl, 'attr') ?>"><?= $e($b['text']) ?> &rarr;</a><?php else : ?><?= $e($b['text']) ?><?php endif; ?></p></div>
<?php break;
        case 'case': ?>
<div class="ia-card ia-case ia-c-<?= $col($b['color']) ?>">
 <div>
  <h3><?= $e($b['title']) ?></h3>
  <div class="ia-when"><?= $e($b['when']) ?></div>
  <div class="ia-facts">
   <?php foreach ($b['facts'] as $f) : ?>
   <div><b><?= $e($f[0]) ?></b><?php if (is_array($f[1])) : ?><div class="ia-chips"><?php foreach ($f[1] as $chip) : ?><span><?= $e($chip) ?></span><?php endforeach; ?></div><?php else : ?><span><?= $e($f[1]) ?></span><?php endif; ?></div>
   <?php endforeach; ?>
  </div>
 </div>
 <div class="ia-stat"><div class="ia-n"><?= $e($b['stat'][0]) ?></div><span><?= $b['stat'][1] ?></span></div>
</div>
<?php break;
        case 'flow': ?>
<div class="ia-card ia-flow">
 <h3><?= $e($b['title']) ?></h3>
 <div class="ia-nodes">
  <?php foreach ($b['nodes'] as $i => $n) : ?>
  <?php if ($i > 0) : ?><div class="ia-arrow" aria-hidden="true"><i></i><?= $e($b['arrow']) ?></div><?php endif; ?>
  <div class="ia-node<?= !empty($n['accent']) ? ' ia-c2' : '' ?>">
   <svg class="ia-ico" viewBox="0 0 24 24" fill="none" stroke="<?= !empty($n['accent']) ? '#2A9BB0' : '#0E1A3A' ?>" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icons[$n['icon']] ?? '' ?></svg>
   <div class="ia-tagline"><?= $e($n['tag']) ?></div><b><?= $e($n['title']) ?></b><span><?= $e($n['text']) ?></span>
  </div>
  <?php endforeach; ?>
 </div>
 <div class="ia-rule">
  <?php foreach ($b['rule'] as $r) : ?><div><b><?= $e($r[0]) ?></b><?= $e($r[1]) ?></div><?php endforeach; ?>
 </div>
</div>
<?php break;
        case 'heading': ?>
<h3 class="ia-sect"><?= $e($b['text']) ?></h3>
<?php break;
        case 'mistakes': ?>
<div class="ia-mistakes">
 <?php foreach ($b['items'] as $m) : ?>
 <div class="ia-card ia-mist"><div class="ia-x" aria-hidden="true">&#10005;</div><div><b><?= $e($m[0]) ?></b><span><?= $e($m[1]) ?></span></div></div>
 <?php endforeach; ?>
</div>
<?php break;
        case 'digits': ?>
<div class="ia-digits">
 <?php foreach ($b['items'] as $d) : $new = !empty($d[2]); ?>
 <div class="ia-card ia-dg<?= $new ? ' ia-new' : '' ?>"><?php if ($new) : ?><em><?= $e($b['new']) ?></em><?php else : ?><em class="ia-sp" aria-hidden="true">.</em><?php endif; ?><div class="ia-d"><?= $e($d[0]) ?></div><span><?= $e($d[1]) ?></span></div>
 <?php endforeach; ?>
</div>
<?php break;
        case 'expl': ?>
<div class="ia-expl">
 <?php foreach ($b['items'] as $x) : ?><div class="ia-card"><b><?= $e($x[0]) ?></b><span><?= $e($x[1]) ?></span></div><?php endforeach; ?>
</div>
<?php break;
    endswitch;
endforeach; ?>
