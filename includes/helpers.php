<?php
// includes/helpers.php - small shared helpers.

function e($value): string                       // escape output (XSS protection)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function flash_set(string $type, string $msg): void   // $type: success | error
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_get(): ?array                      // shown once, then cleared
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void                       // call at the top of every POST handler
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(400);
        exit('Invalid request. Go back and try again.');
    }
}

function badge(string $status): string
{
    $labels = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'completed' => 'Completed',
        'cancelled' => 'Cancelled', 'rejected' => 'Rejected', 'no_show' => 'No-show',
    ];
    $key = isset($labels[$status]) ? $status : 'pending';
    return '<span class="badge badge-' . $key . '">' . $labels[$key] . '</span>';
}

function icon(string $name): string
{
    $p = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5h4"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'dentist'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
        'schedule'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M8 14h2M14 14h2M8 18h2"/>',
        'services'  => '<path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
        'lookups'   => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
        'reports'   => '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>',
        'settings'  => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
        'external'  => '<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
        'logout'    => '<path d="M10 4H4v16h6M16 8l4 4-4 4M20 12H9"/>',
        'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/>',
        'moon'      => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
        'menu'      => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'chevron'   => '<path d="M6 9l6 6 6-6"/>',
        'activity'  => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'layers'    => '<path d="M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($p[$name] ?? '') . '</svg>';
}

// ---------------------------------------------------------------- added for the admin pages

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function fmt_date(?string $d): string
{
    return $d ? date('M j, Y', strtotime($d)) : '-';
}

function fmt_time(?string $t): string
{
    return $t ? date('g:i A', strtotime($t)) : '';
}

function get_setting(string $key, string $default = ''): string
{
    try {
        $st = db()->prepare('SELECT svalue FROM settings WHERE skey = ?');
        $st->execute([$key]);
        $v = $st->fetchColumn();
        return $v === false ? $default : (string)$v;
    } catch (Throwable $e) {
        return $default;
    }
}

// ---------------------------------------------------------------- image uploads
// With SUPABASE_URL + SUPABASE_SERVICE_KEY set (Vercel), images go to Supabase Storage, because Vercel's disk is
// read-only and wiped between requests. Without them (XAMPP), images are saved in the /uploads folder as before.
// Either way the database stores the same short path, e.g. "dentists/ab12cd34ef56ab78.png".

function storage_enabled(): bool
{
    return SUPABASE_URL !== '' && SUPABASE_SERVICE_KEY !== '';
}

// Address of an uploaded image for use in <img src>. $localPrefix is how a page reaches the site root locally.
function upload_url(?string $rel, ?string $localPrefix = null): string
{
    if (!$rel) {
        return '';
    }
    if (storage_enabled()) {
        return rtrim(SUPABASE_URL, '/') . '/storage/v1/object/public/' . rawurlencode(SUPABASE_BUCKET) . '/' . $rel;
    }
    return ($localPrefix ?? BASE_URL . '/') . 'uploads/' . $rel;
}

function storage_request(string $method, string $path, ?string $body = null, ?string $contentType = null): bool
{
    $ch = curl_init(rtrim(SUPABASE_URL, '/') . '/storage/v1/' . $path);
    $headers = ['Authorization: Bearer ' . SUPABASE_SERVICE_KEY, 'apikey: ' . SUPABASE_SERVICE_KEY];
    if ($contentType) { $headers[] = 'Content-Type: ' . $contentType; }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    if ($body !== null) { curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
    curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code >= 200 && $code < 300;
}

// Validates and stores an uploaded image. Returns "subdir/file.ext" or null. Sets $error on failure.
function upload_image(string $field, string $subdir, ?string &$error = null): ?string
{
    $error = null;
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) { $error = 'Upload failed. Try a smaller image.'; return null; }
    if ($f['size'] > 2 * 1024 * 1024)  { $error = 'The image must be 2 MB or smaller.'; return null; }

    $info  = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) { $error = 'Only JPG, PNG, or WEBP images are allowed.'; return null; }

    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    $rel  = $subdir . '/' . $name;

    if (storage_enabled()) {
        $ok = storage_request('POST', 'object/' . rawurlencode(SUPABASE_BUCKET) . '/' . $rel,
                              file_get_contents($f['tmp_name']), $info['mime']);
        if (!$ok) { $error = 'Could not save the image.'; return null; }
        return $rel;
    }

    $dir = __DIR__ . '/../uploads/' . $subdir;
    if (!is_dir($dir)) { mkdir($dir, 0755, true); }
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) { $error = 'Could not save the image.'; return null; }
    return $rel;
}

// Removes an image this site uploaded. Only paths made by upload_image() are accepted, so nothing else can be deleted.
function delete_upload(?string $rel): void
{
    if (!$rel || !preg_match('#^(dentists|hmos)/[a-f0-9]{16}\.(jpg|png|webp)$#', $rel)) {
        return;
    }
    if (storage_enabled()) {
        storage_request('DELETE', 'object/' . rawurlencode(SUPABASE_BUCKET) . '/' . $rel);
        return;
    }
    $file = __DIR__ . '/../uploads/' . $rel;
    if (is_file($file)) {
        @unlink($file);
    }
}
