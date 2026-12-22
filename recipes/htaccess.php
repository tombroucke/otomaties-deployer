<?php

namespace Otomaties\Deployer\Recipes\Htaccess;

use function Deployer\desc;
use function Deployer\get;
use function Deployer\run;
use function Deployer\task;
use function Deployer\test;
use function Deployer\writeln;
use function Otomaties\Deployer\cleanPath;
use function Otomaties\Deployer\createFileIfNotExists;

require_once __DIR__ . '/../functions.php';

desc('Add .htaccess rule: disable access to sensitive files');
task('htaccess:disable_access_to_sensitive_files', function () {
    appendToHtaccess('snippets/htaccess/sensitive-files.txt');
});

desc('Add .htaccess rule: disable access to blade files');
task('htaccess:disable_access_to_blade_files', function () {
    appendToHtaccess('snippets/htaccess/disable-access-to-blade-files.txt');
});

desc('Add .htaccess rule: disable xmlrpc');
task('htaccess:disable_xmlrpc', function () {
    appendToHtaccess('snippets/htaccess/disable-xmlrpc.txt');
});

desc('Add .htaccess rule: 7G firewall');
task('htaccess:7g_firewall', function () {
    appendToHtaccess('snippets/htaccess/7g-firewall.txt');
});

desc('Add .htaccess rule: cache headers');
task('htaccess:cache_headers', function () {
    appendToHtaccess('snippets/htaccess/cache-headers.txt');
});

desc('Add .htaccess rule: Security headers');
task('htaccess:security_headers', function () {
    appendToHtaccess('snippets/htaccess/security-headers.txt');
});

desc('Patch .htaccess: allow blob: web workers in Content-Security-Policy');
task('htaccess:csp_allow_blob_workers', function () {
    $deployPath = get('deploy_path');
    $webRoot = get('web_root');

    $htaccessPath = cleanPath("{$deployPath}/shared/{$webRoot}/.htaccess");

    if (! test('[ -f ' . escapeshellarg($htaccessPath) . ' ]')) {
        writeln('<comment>.htaccess not found, skipping</comment>');

        return;
    }

    // Only touch Content-Security-Policy header lines:
    // 1. fix invalid `worker-src: blob:` (with colon)
    // 2. drop any other colon after worker-src
    // 3. add worker-src if missing
    // 4. add blob: to an existing worker-src that lacks it
    $sedScript = <<<'SED'
/Content-Security-Policy[[:space:]]\+"/{
s/worker-src:[[:space:]]*blob:[[:space:]]*;/worker-src 'self' blob:;/g
s/worker-src:[[:space:]]*blob:[[:space:]]*"/worker-src 'self' blob:;"/g
s/worker-src:[[:space:]]*/worker-src /g
/worker-src/!s/\(Content-Security-Policy[[:space:]]\+"\)/\1worker-src 'self' blob:; /
/worker-src[^;"]*blob:/!s/\(worker-src[^;"]*\)/\1 blob:/
}
SED;

    run('sed -i ' . escapeshellarg($sedScript) . ' ' . escapeshellarg($htaccessPath));
});

desc('Patch .htaccess: allow blob: frames in Content-Security-Policy');
task('htaccess:csp_allow_blob_frames', function () {
    $deployPath = get('deploy_path');
    $webRoot = get('web_root');

    $htaccessPath = cleanPath("{$deployPath}/shared/{$webRoot}/.htaccess");

    if (! test('[ -f ' . escapeshellarg($htaccessPath) . ' ]')) {
        writeln('<comment>.htaccess not found, skipping</comment>');

        return;
    }

    // Only touch Content-Security-Policy header lines that have a frame-src
    // (without one, default-src governs frames and is left alone):
    // 1. drop the redundant youtube-nocookie.com source (https: covers it)
    // 2. add blob: to frame-src if it lacks it
    $sedScript = <<<'SED'
/Content-Security-Policy[[:space:]]\+"/{
s/\(frame-src[^;"]*\)[[:space:]]\+youtube-nocookie\.com/\1/g
/frame-src[^;"]*blob:/!s/\(frame-src[^;"]*\)/\1 blob:/
}
SED;

    run('sed -i ' . escapeshellarg($sedScript) . ' ' . escapeshellarg($htaccessPath));
});

function appendToHtaccess(string $filepath): void
{
    $deployPath = get('deploy_path');
    $webRoot = get('web_root');

    $htaccessPath = cleanPath("{$deployPath}/shared/{$webRoot}/.htaccess");
    $content = PHP_EOL . '# Otomaties deployer: ' . $filepath . PHP_EOL;

    $content .= file_get_contents(dirname(__DIR__) . '/' . $filepath);

    if (! test("grep -q {$filepath} {$htaccessPath}")) {
        createFileIfNotExists($htaccessPath);
        // Append content to .htaccess
        $slashedContent = addcslashes($content, '"`$\\');
        run("echo \"{$slashedContent}\" >> {$htaccessPath}");
    }
}

desc('Add all .htaccess rules');
task('htaccess:add_all_rules', [
    'htaccess:disable_access_to_sensitive_files',
    'htaccess:disable_access_to_blade_files',
    'htaccess:disable_xmlrpc',
    'htaccess:7g_firewall',
    'htaccess:cache_headers',
    'htaccess:security_headers',
    'htaccess:csp_allow_blob_workers',
    'htaccess:csp_allow_blob_frames',
]);
