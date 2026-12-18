<?php

function outputOf(array $command): string
{
    $p = proc_open($command, [STDIN, ['pipe', 'w'], STDERR], $pipes);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($p) !== 0) {
        exit(1);
    }

    return $out;
}
function problem($path, $line, $msg)
{
    fwrite(STDERR, "$path:$line $msg\n");
    exit(1);
}
$tmp = sys_get_temp_dir().'/eco-check-'.bin2hex(random_bytes(10));
mkdir($tmp, 0700);
$paths = [];
register_shutdown_function(function () use (&$paths, $tmp) {
    foreach (array_keys($paths) as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }rmdir($tmp);
});
foreach (explode(chr(0), outputOf(['git', 'diff', '--cached', '--name-only', '--diff-filter=ACMR', '-z'])) as $path) {
    if (! $path) {
        continue;
    }
    if (str_starts_with(basename($path), '.env') && $path !== 'ecocity/.env.example') {
        problem($path, 1, 'Environment files cannot be committed');
    }
    if ((int) outputOf(['git', 'cat-file', '-s', ':'.$path]) > 1048576) {
        problem($path, 1, 'Larger than 1 MiB');
    }
    if (! str_ends_with($path, '.php')) {
        continue;
    }
    $content = outputOf(['git', 'show', ':'.$path]);
    if (preg_match('/\b(dd|dump|var_dump|ray)\s*\(/i', $content, $m, PREG_OFFSET_CAPTURE)) {
        problem($path, substr_count(substr($content, 0, $m[0][1]), "\n") + 1, 'Remove debug call');
    }
    $file = $tmp.'/'.count($paths).'-'.basename($path);
    $paths[$file] = $path;
    file_put_contents($file, $content);
    $p = proc_open([PHP_BINARY, '-l', $file], [STDIN, ['pipe', 'w'], STDERR], $pipes);
    $msg = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    if (proc_close($p)) {
        problem($path, 1, $msg);
    }
}
$php = array_filter(array_keys($paths), fn ($p) => ! str_ends_with($p, '.blade.php'));
if ($php) {
    $p = proc_open([PHP_BINARY, 'ecocity/vendor/bin/pint', '--test', '--quiet', ...$php], [STDIN, STDOUT, STDERR], $pipes);
    if (proc_close($p) !== 0) {
        foreach ($php as $file) {
            $p = proc_open([PHP_BINARY, 'ecocity/vendor/bin/pint', $file, '--quiet'], [STDIN, STDOUT, STDERR], $pipes);
            proc_close($p);
            $old = explode("\n", outputOf(['git', 'show', ':'.$paths[$file]]));
            foreach (file($file, FILE_IGNORE_NEW_LINES) as $i => $line) {
                if ($line !== ($old[$i] ?? null)) {
                    problem($paths[$file], $i + 1, 'Run Laravel Pint');
                }
            }
        }
        problem(implode(', ', $paths), 1, 'Pint failed');
    }
}
