<?php
/**
 * One hero book in plain HTML/CSS, on screen with the first paint. books3d-worker.js draws
 * the same book in the same place, and takes over once three.js has loaded.
 * @var array $b  title, author, code, tint
 * @var int $i
 * @var array $spots  desktop and mobile resting places (see home/index.php)
 */
[$lines, $size] = jacket_title($b['title']);
[$x, $y, $tiltX, $tiltY, $z] = $spots['desktop'][$i];
[$mx, $my, $mTiltX, $mTiltY, $mz] = $spots['mobile'][$i];
$spin = ($i % 2 ? 1 : -1) * (0.6 + $i * 0.15);
$codeSize = min(44, (int) floor(124 / max(1, mb_strlen($b['code'])) / 0.64));
$curve = 820 * (0.5 + ($i % 3) * 0.04);
?>
<div class="book3d book3d-<?= e($b['tint']) ?>" style="--x:<?= $x ?>;--y:<?= $y ?>;--tx:<?= $tiltX ?>;--ty:<?= $tiltY ?>;--z:<?= $z ?>;--mx:<?= $mx ?>;--my:<?= $my ?>;--mtx:<?= $mTiltX ?>;--mty:<?= $mTiltY ?>;--mz:<?= $mz ?>;--spin:<?= $spin ?>;--i:<?= $i ?>">
  <i class="f-back"></i><i class="f-edge"></i><i class="f-top"></i><i class="f-bottom"></i>
  <i class="f-spine"><b><?= e($b['code'] . '  ' . $b['title']) ?></b></i>
  <svg class="f-front" viewBox="0 0 600 820">
    <path class="j-wave" d="M0 508C150 <?= $curve ?> 270 672 420 574C510 525 570 640 600 590V820H0Z"/>
    <text class="j-title" font-size="<?= $size ?>"><?php foreach ($lines as $k => $line): ?><tspan x="46" y="<?= round(70 + $size * 0.8 + $k * $size * 0.92, 1) ?>"><?= e($line) ?></tspan><?php endforeach; ?></text>
    <text class="j-author" x="48" y="<?= round(114 + count($lines) * $size * 0.92, 1) ?>"><?= e($b['author']) ?></text>
    <circle cx="480" cy="690" r="78"/>
    <text class="j-code" font-size="<?= $codeSize ?>" transform="translate(480 690) rotate(-14.3)" y="<?= round($codeSize * 0.36) ?>"><?= e($b['code']) ?></text>
    <text class="j-note" transform="translate(52 756) rotate(-4.6)">used, loved</text>
    <rect x="5" y="5" width="590" height="810"/>
  </svg>
</div>
