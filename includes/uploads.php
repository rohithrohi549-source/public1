<?php
const MAX_IMG_BYTES = 3 * 1024 * 1024;     // 3 MB per image
const MAX_ZIP_BYTES = 100 * 1024 * 1024;   // 100 MB per ZIP
const MAX_UNZIPPED_BYTES = 250 * 1024 * 1024;
const PREVIEW_EXT = ['html','htm','css','js','mjs','json','map','png','jpg','jpeg','gif','webp','avif','svg','ico','woff','woff2','ttf','otf','eot','txt','xml','webmanifest','mp4','webm','mp3','pdf'];

function upload_error_text(int $c): string {
    switch ($c) {
        case UPLOAD_ERR_INI_SIZE: case UPLOAD_ERR_FORM_SIZE: return 'File is larger than the server upload limit.';
        case UPLOAD_ERR_PARTIAL: return 'File was only partly uploaded. Try again.';
        case UPLOAD_ERR_NO_FILE: return 'No file was uploaded.';
        default: return 'Upload failed (error code ' . $c . ').';
    }
}
function ensure_dir(string $d): void { if (!is_dir($d) && !mkdir($d, 0755, true)) throw new RuntimeException('Cannot create folder: ' . basename($d)); }
function files_array(string $key): array {
    $out = [];
    if (empty($_FILES[$key]) || !is_array($_FILES[$key]['name'])) return $out;
    foreach ($_FILES[$key]['name'] as $i => $n) {
        if ($_FILES[$key]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'tmp_name' => $_FILES[$key]['tmp_name'][$i], 'error' => $_FILES[$key]['error'][$i], 'size' => $_FILES[$key]['size'][$i]];
    }
    return $out;
}
function save_image(array $f, string $dir): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_text((int)$f['error']));
    if ($f['size'] > MAX_IMG_BYTES) throw new RuntimeException('Each image must be under 3 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($f['tmp_name'])) throw new RuntimeException('Images must be real JPG, PNG or WEBP files.');
    ensure_dir($dir);
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Could not store the image.');
    return $name;
}
function save_zip(array $f): string {
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException(upload_error_text((int)$f['error']));
    if ($f['size'] > MAX_ZIP_BYTES) throw new RuntimeException('ZIP must be under 100 MB.');
    if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'zip') throw new RuntimeException('The product file must be a .zip.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, ['application/zip', 'application/x-zip-compressed'], true)) throw new RuntimeException('That file is not a valid ZIP.');
    $z = new ZipArchive();
    if ($z->open($f['tmp_name']) !== true || $z->numFiles < 1) throw new RuntimeException('The ZIP is corrupt or empty.');
    $z->close();
    $dir = ROOT_PATH . '/private/products'; ensure_dir($dir);
    $name = bin2hex(random_bytes(16)) . '.zip';
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Could not store the ZIP.');
    return $name;
}
function rrmdir(string $d): void {
    if (!is_dir($d)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $i) {
        $i->isDir() ? @rmdir($i->getPathname()) : @unlink($i->getPathname());
    }
    @rmdir($d);
}
/** Shallowest index.html inside previews/html/<id>/, as a path relative to the site root, or null. */
function find_preview_index(int $id): ?string {
    $base = ROOT_PATH . '/previews/html/' . $id;
    if (!is_dir($base)) return null;
    $best = null; $bestDepth = 99;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (!$f->isFile() || !in_array(strtolower($f->getFilename()), ['index.html', 'index.htm'], true)) continue;
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base) + 1));
        $depth = substr_count($rel, '/');
        if ($depth < $bestDepth) { $best = $rel; $bestDepth = $depth; }
    }
    return $best ? 'previews/html/' . $id . '/' . $best : null;
}
/** Safely unpack an HTML template ZIP into previews/html/<id>/. Only whitelisted file types are extracted (no PHP). */
function extract_preview(string $zipPath, int $id): ?string {
    $z = new ZipArchive();
    if ($z->open($zipPath) !== true) throw new RuntimeException('Cannot open ZIP for preview.');
    if ($z->numFiles > 4000) throw new RuntimeException('ZIP has too many files for preview.');
    $names = []; $total = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $st = $z->statIndex($i); $n = str_replace('\\', '/', $st['name']);
        if ($n === '' || substr($n, -1) === '/' || strpos($n, "\0") !== false || $n[0] === '/' || preg_match('#^[A-Za-z]:#', $n)) continue;
        $parts = explode('/', $n);
        if (in_array('..', $parts, true) || $parts[0] === '__MACOSX') continue;
        if (!in_array(strtolower(pathinfo($n, PATHINFO_EXTENSION)), PREVIEW_EXT, true)) continue;
        $total += $st['size'];
        if ($total > MAX_UNZIPPED_BYTES) throw new RuntimeException('ZIP is too large when unpacked.');
        $names[$i] = $n;
    }
    if (!$names) { $z->close(); return null; }
    $tops = array_unique(array_map(fn($n) => explode('/', $n)[0], $names));
    $strip = '';
    if (count($tops) === 1) { $all = true; foreach ($names as $n) if (strpos($n, '/') === false) $all = false; if ($all) $strip = $tops[array_key_first($tops)] . '/'; }
    $dest = ROOT_PATH . '/previews/html/' . $id;
    rrmdir($dest); ensure_dir($dest);
    foreach ($names as $i => $n) {
        $rel = $strip !== '' ? substr($n, strlen($strip)) : $n;
        $target = $dest . '/' . $rel; ensure_dir(dirname($target));
        $in = $z->getStream($z->getNameIndex($i)); if (!$in) continue;
        $out = fopen($target, 'wb'); stream_copy_to_stream($in, $out); fclose($out); fclose($in);
    }
    $z->close();
    return find_preview_index($id);
}
