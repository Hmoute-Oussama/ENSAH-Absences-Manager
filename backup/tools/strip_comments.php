<?php
// Script to backup files and remove comments from PHP/JS/CSS/HTML files
$root = realpath(__DIR__ . '/..');
if ($root === false) {
    echo "Cannot determine project root\n";
    exit(1);
}

$extensions = ['php','js','css','html','htm'];
$backupDir = $root . DIRECTORY_SEPARATOR . 'backups_strip_comments_' . date('Ymd_His');
mkdir($backupDir, 0755, true);

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
$modified = [];
foreach ($rii as $file) {
    if ($file->isDir()) continue;
    $path = $file->getPathname();
    // skip backup dir and vendor if any
    if (strpos($path, $backupDir) === 0) continue;
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($ext, $extensions)) continue;
    $rel = substr($path, strlen($root) + 1);
    // copy backup
    $targetBackup = $backupDir . DIRECTORY_SEPARATOR . $rel;
    $dir = dirname($targetBackup);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    copy($path, $targetBackup);

    $content = file_get_contents($path);
    $orig = $content;
    if ($ext === 'php') {
        // Use PHP tokenizer to remove comments safely
        $tokens = token_get_all($content);
        $out = '';
        foreach ($tokens as $token) {
            if (is_array($token)) {
                $id = $token[0];
                $text = $token[1];
                if ($id === T_COMMENT || $id === T_DOC_COMMENT) {
                    // skip
                    continue;
                }
                $out .= $text;
            } else {
                $out .= $token;
            }
        }
        $content = $out;
    } else {
        // Remove HTML comments
        if ($ext === 'html' || $ext === 'htm') {
            $content = preg_replace('/<!--([\s\S]*?)-->/', '', $content);
        }
        // Remove block comments /* */
        $content = preg_replace('/\/\*[\s\S]*?\*\//', '', $content);
        // Remove line comments // but avoid protocol like http:// by negative lookbehind for ':'
        $content = preg_replace('/(?<!:)\/\/.*$/m', '', $content);
    }

    // Normalize multiple blank lines
    $content = preg_replace('/\n{3,}/', "\n\n", $content);

    if ($content !== $orig) {
        file_put_contents($path, $content);
        $modified[] = $rel;
    }
}

echo "Backup created at: $backupDir\n";
if (count($modified) === 0) {
    echo "No files modified.\n";
} else {
    echo "Modified files:\n";
    foreach ($modified as $m) echo " - $m\n";
}

echo "Done.\n";

?>
