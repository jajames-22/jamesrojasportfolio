<?php
/**
 * Helper Functions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape HTML output for safety
 */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize user input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return trim(htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8'));
}

/**
 * Set or get a flash message
 */
function setFlash($key, $message, $type = 'success') {
    $_SESSION['flash'][$key] = [
        'message' => $message,
        'type' => $type
    ];
}

function getFlash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $flash = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $flash;
    }
    return null;
}

/**
 * Handle secure image upload
 * Returns relative path from project root (e.g. "assets/uploads/filename.png"),
 * or a base64 data URI when the filesystem is read-only (e.g. Vercel serverless),
 * or false on invalid file / upload error.
 */
function uploadImage($file, $targetSubfolder = 'assets/uploads/') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
        return false;
    }

    $mimeMap = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'webp' => 'image/webp',
    ];

    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension'] ?? '');

    if (!isset($mimeMap[$extension])) {
        return false;
    }

    // Determine target directory on filesystem relative to project root
    $projectRoot = dirname(__DIR__);
    $uploadDir = $projectRoot . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $targetSubfolder);

    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0777, true);
    }

    if (is_dir($uploadDir) && is_writable($uploadDir)) {
        // Generate unique filename
        $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fileInfo['filename']);
        $newFileName = $baseName . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $newFileName;

        if (@move_uploaded_file($file['tmp_name'], $destination)) {
            return rtrim($targetSubfolder, '/\\') . '/' . $newFileName;
        }
    }

    // Fallback for read-only serverless filesystems (e.g. Vercel): store as data URI
    $rawData = @file_get_contents($file['tmp_name']);
    if ($rawData !== false && $rawData !== '') {
        return 'data:' . $mimeMap[$extension] . ';base64,' . base64_encode($rawData);
    }

    return false;
}

/**
 * Resolve an asset path or data/external URL for <img src="...">
 */
function assetUrl($path, $prefix = '') {
    $path = (string)$path;
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(data:|https?://|/)#i', $path)) {
        return $path;
    }
    return $prefix . $path;
}

/**
 * Ensure a table column can hold long values (e.g. base64 data URIs)
 */
function ensureTextColumn($db, $table, $column) {
    try {
        $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'pgsql') {
            $db->exec("ALTER TABLE {$table} ALTER COLUMN {$column} TYPE TEXT");
        } else {
            $db->exec("ALTER TABLE {$table} MODIFY COLUMN {$column} LONGTEXT NOT NULL");
        }
    } catch (Exception $e) {
        // Ignore if already wide enough or permissions disallow ALTER
    }
}

/**
 * Convert multiline services string into HTML with <br>
 */
function renderServicesHtml($rawText) {
    $lines = preg_split('/\r\n|\r|\n/', trim($rawText));
    $escapedLines = array_map('e', array_filter($lines, 'strlen'));
    return implode('<br>', $escapedLines);
}

