<?php
// FILE: /app/helpers/FileUpload.php

/**
 * FileUpload Helper Class
 * Handles secure file uploads with validation
 * Compatible with PHP 7.0+
 */
class FileUpload {

    /**
     * Upload errors
     * @var array
     */
    private $errors = array();

    /**
     * Allowed MIME types
     * @var array
     */
    private $allowedMimeTypes = array(
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'doc' => 'application/msword',
        'odt' => 'application/vnd.oasis.opendocument.text',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'zip' => 'application/zip',
        'csv' => 'text/csv'
    );

    /**
     * Maximum file size in bytes
     * @var int
     */
    private $maxSize;

    /**
     * Upload directory
     * @var string
     */
    private $uploadDir;

    /**
     * Constructor
     * @param string $uploadDir
     * @param int $maxSize
     */
    public function __construct($uploadDir = null, $maxSize = null) {
        $this->uploadDir = $uploadDir ?: UPLOADS_PATH;
        $this->maxSize = $maxSize ?: UPLOAD_MAX_SIZE;

        // Ensure upload directory exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * Upload file
     * @param array $file $_FILES array element
     * @param string $subfolder Optional subfolder
     * @return array|bool Upload info or false on failure
     */
    public function upload($file, $subfolder = '') {
        // Reset errors
        $this->errors = array();

        // Check for upload errors
        if (!isset($file['error']) || is_array($file['error'])) {
            $this->errors[] = 'Invalid file upload';
            return false;
        }

        // Check error code
        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $this->errors[] = 'File size exceeds limit';
                return false;
            case UPLOAD_ERR_NO_FILE:
                $this->errors[] = 'No file was uploaded';
                return false;
            default:
                $this->errors[] = 'Unknown upload error';
                return false;
        }

        // Check file size
        if ($file['size'] > $this->maxSize) {
            $this->errors[] = 'File size exceeds maximum allowed size';
            return false;
        }

        // Get file extension
        $originalName = basename($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // Validate extension
        if (!isset($this->allowedMimeTypes[$extension])) {
            $this->errors[] = 'File type not allowed';
            return false;
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimes = array_values($this->allowedMimeTypes);
        if (!in_array($mimeType, $allowedMimes)) {
            $this->errors[] = 'Invalid file type';
            return false;
        }

        // Generate unique filename
        $uniqueName = $this->generateUniqueFilename($extension);

        // Prepare upload path
        $uploadPath = $this->uploadDir;
        if ($subfolder) {
            $uploadPath .= '/' . trim($subfolder, '/');
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
        }

        $filePath = $uploadPath . '/' . $uniqueName;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            $this->errors[] = 'Failed to move uploaded file';
            return false;
        }

        // Return upload info
        return array(
            'original_name' => $originalName,
            'stored_name' => $uniqueName,
            'file_path' => $filePath,
            'relative_path' => str_replace(ROOT_PATH, '', $filePath),
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size' => $file['size']
        );
    }

    /**
     * Generate unique filename
     * @param string $extension
     * @return string
     */
    private function generateUniqueFilename($extension) {
        return bin2hex(random_bytes(16)) . '_' . time() . '.' . $extension;
    }

    /**
     * Delete file
     * @param string $filePath
     * @return bool
     */
    public function delete($filePath) {
        // Security: ensure file is within upload directory
        $realPath = realpath($filePath);
        $uploadDirReal = realpath($this->uploadDir);

        if ($realPath === false || strpos($realPath, $uploadDirReal) !== 0) {
            return false;
        }

        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }

        return false;
    }

    /**
     * Get upload errors
     * @return array
     */
    public function getErrors() {
        return $this->errors;
    }

    /**
     * Check if upload has errors
     * @return bool
     */
    public function hasErrors() {
        return !empty($this->errors);
    }

    /**
     * Format file size for display
     * @param int $bytes
     * @return string
     */
    public static function formatSize($bytes) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, 2) . ' ' . $units[$pow];
    }
}
