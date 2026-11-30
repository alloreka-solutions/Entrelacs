<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/database.php';

$previous = getenv('ENTRELACS_DB_PATH');
$directory = sys_get_temp_dir() . '/entrelacs-test-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) throw new RuntimeException('Cannot create test directory.');
$path = $directory . '/test.sqlite';
$count = 0;
function path_check(bool $condition, string $label): void {
    global $count;
    if (!$condition) throw new RuntimeException($label);
    ++$count;
    echo "PASS $label\n";
}
function path_reject(string $path, string $label): void {
    putenv('ENTRELACS_DB_PATH=' . $path);
    try { app_database_path(); } catch (RuntimeException $e) { path_check(true, $label); return; }
    throw new RuntimeException($label);
}
try {
    putenv('ENTRELACS_DB_PATH');
    path_check(app_database_path() === dirname(__DIR__) . '/storage/database/app.sqlite', 'default unchanged');
    putenv('ENTRELACS_DB_PATH=' . $path);
    path_check(app_database_path() === realpath($directory) . DIRECTORY_SEPARATOR . 'test.sqlite', 'private fixture accepted');
    path_check(!file_exists($path), 'resolution does not create a database');
    path_reject(dirname(__DIR__) . '/storage/database/app.sqlite', 'production override rejected');
    path_reject($directory . '/wrong.sqlite', 'unexpected filename rejected');
    path_reject($directory . '/missing/test.sqlite', 'missing directory rejected');
    path_reject(sys_get_temp_dir() . '/test.sqlite', 'shared temporary root rejected');
    if (DIRECTORY_SEPARATOR === '/') {
        chmod($directory, 0755);
        clearstatcache();
        path_reject($path, 'non-private directory rejected');
        chmod($directory, 0700);
        clearstatcache();
        symlink($directory . '/nonexistent', $path);
        path_reject($path, 'symlink rejected');
        unlink($path);
    }
    mkdir($path, 0700);
    path_reject($path, 'directory instead of file rejected');
    rmdir($path);
    echo "$count assertions PASS\n";
} finally {
    if (is_link($path) || is_file($path)) unlink($path);
    if (is_dir($path)) rmdir($path);
    rmdir($directory);
    putenv($previous === false ? 'ENTRELACS_DB_PATH' : 'ENTRELACS_DB_PATH=' . $previous);
}
