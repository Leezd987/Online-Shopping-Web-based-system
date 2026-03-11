<?php
// includes/validation.php

function validateRequired(string $value, string $field): ?string {
    return (trim($value) === '') ? "$field is required." : null;
}

function validateMinLength(string $value, string $field, int $min): ?string {
    return (strlen(trim($value)) < $min) ? "$field must be at least $min characters." : null;
}

function validateMaxLength(string $value, string $field, int $max): ?string {
    return (strlen(trim($value)) > $max) ? "$field must not exceed $max characters." : null;
}

function validateEmail(string $value): ?string {
    return (!filter_var(trim($value), FILTER_VALIDATE_EMAIL)) ? "Please enter a valid email address." : null;
}

function validatePasswordMatch(string $pw, string $confirm): ?string {
    return ($pw !== $confirm) ? "Passwords do not match." : null;
}

function validatePhone(string $value): ?string {
    $cleaned = preg_replace('/[\s\-\(\)]/', '', $value);
    return (!preg_match('/^\+?[0-9]{8,15}$/', $cleaned)) ? "Please enter a valid phone number." : null;
}

/**
 * Validate an uploaded image file.
 * Returns an error string, or null if valid (or no file uploaded).
 */
function validateImageUpload(array $file): ?string {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK)      return "File upload error (code: {$file['error']}).";
    if ($file['size'] > MAX_FILE_SIZE)          return "File size must not exceed 2MB.";

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) {
        return "Only JPG, PNG, GIF and WEBP images are allowed.";
    }
    return null;
}

/**
 * Move uploaded image to destination. Returns new filename, or null on failure / no file.
 */
function saveUploadedImage(array $file, string $destDir, string $prefix = ''): ?string {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;

    // Create directory if it does not exist
    if (!is_dir($destDir)) {
        mkdir($destDir, 0777, true);
    }

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $prefix . uniqid() . '.' . $ext;

    $destPath = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        return $filename;
    }

    return null;
}