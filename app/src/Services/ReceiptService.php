<?php

namespace App\Services;

/**
 * Saves, finds and deletes receipt files. They are stored outside the public folder,
 * so a receipt can only be opened through the app, by the user it belongs to.
 */
class ReceiptService
{
    public const MAX_SIZE = 5 * 1024 * 1024;

    // the real file type (not the name the user gave it) => extension we save it with
    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const FOLDER = __DIR__ . '/../../storage/receipts/';

    /**
     * Checks an uploaded file from $_FILES. Returns an error message, or null when it is fine.
     */
    public function validate(?array $file): ?string
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE
            || ($error === UPLOAD_ERR_OK && $file['size'] > self::MAX_SIZE)) {
            return 'The receipt is too big, the maximum is 5 MB.';
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return 'The receipt could not be uploaded. Please try again.';
        }
        if ($this->typeOf($file['tmp_name']) === null) {
            return 'The receipt must be a JPG, PNG, WebP or PDF file.';
        }

        return null;
    }

    public function hasUpload(?array $file): bool
    {
        return $file !== null && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    }

    /**
     * Moves a checked upload into the receipts folder and returns the new file name.
     */
    public function store(array $file): string
    {
        if (!is_dir(self::FOLDER) && !mkdir(self::FOLDER, 0775, true) && !is_dir(self::FOLDER)) {
            throw new \RuntimeException('Could not create the receipts folder.');
        }

        // a random name, so names can't be guessed and the user's file name is never used as a path
        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_TYPES[$this->typeOf($file['tmp_name'])];
        if (!move_uploaded_file($file['tmp_name'], self::FOLDER . $name)) {
            throw new \RuntimeException('Could not save the receipt.');
        }

        return $name;
    }

    /**
     * Full path of a stored receipt, or null when the file is missing.
     */
    public function path(string $name): ?string
    {
        // only names we made ourselves, so a value like ../../.env can never be read
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/D', $name)) {
            return null;
        }
        $path = self::FOLDER . $name;
        return is_file($path) ? $path : null;
    }

    public function mimeType(string $path): string
    {
        return $this->typeOf($path) ?? 'application/octet-stream';
    }

    public function delete(?string $name): void
    {
        $path = $name === null ? null : $this->path($name);
        if ($path !== null) {
            unlink($path);
        }
    }

    private function typeOf(string $path): ?string
    {
        // finfo reads the start of the file itself, so renaming virus.exe to bon.jpg doesn't work
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        return isset(self::ALLOWED_TYPES[$type]) ? $type : null;
    }
}
