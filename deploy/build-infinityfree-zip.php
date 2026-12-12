<?php
/**
 * Builds bookloop-infinityfree.zip next to the project folder, ready to upload into htdocs.
 * Run from the project root after `composer install`:  php deploy/build-infinityfree-zip.php
 * It includes vendor/ (InfinityFree can't run Composer) and puts config/config.infinityfree.php
 * in as config/config.php. Your local config.php, logs and test uploads are left out.
 */
$root = dirname(__DIR__);
$out = dirname($root) . '/bookloop-infinityfree.zip';

if (!is_dir($root . '/vendor')) {
    exit("Run `composer install` first: the zip must include vendor/.\n");
}
@unlink($out);
$zip = new ZipArchive();
if ($zip->open($out, ZipArchive::CREATE) !== true) {
    exit("Could not create $out\n");
}

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$count = 0;
foreach ($files as $file) {
    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (str_starts_with($rel, '.git/') || $rel === '.git'
        || in_array($rel, ['config/config.php', 'config/config.infinityfree.php', 'storage/cron.last'], true)
        || (str_starts_with($rel, 'storage/') && str_ends_with($rel, '.log'))
        || (preg_match('#^public/uploads/[^/]+$#', $rel) && !in_array(basename($rel), ['.gitkeep', '.htaccess'], true))) {
        continue;
    }
    $zip->addFile($file->getPathname(), $rel);
    $count++;
}
$zip->addFile($root . '/config/config.infinityfree.php', 'config/config.php');
$zip->close();
printf("Wrote %s (%d files, %.1f MB)\n", $out, $count + 1, filesize($out) / 1048576);
