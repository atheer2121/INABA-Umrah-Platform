<?php
/**
 * INABA (إنابة) — Request Document Service
 * Handles server-side validation, secure storage, MIME verification, and compensation cleanup
 * for Umrah request supporting documents.
 */

class RequestDocumentService
{
    /**
     * Canonical maximum file size (5 MB = 5,242,880 bytes).
     */
    public const MAX_FILE_SIZE_BYTES = 5242880;

    /**
     * Whitelist of strictly allowed MIME types and their safe extension mapping.
     */
    public const ALLOWED_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];

    /**
     * Canonical document types matching database/schema.sql ENUM exactly.
     */
    public const ALLOWED_DOCUMENT_TYPES = [
        'death_certificate',
        'medical_report',
        'beneficiary_id',
        'other',
    ];

    protected RequestDocumentRepository $documentRepo;

    public function __construct(?RequestDocumentRepository $documentRepo = null)
    {
        $this->documentRepo = $documentRepo ?? new RequestDocumentRepository();
    }

    /**
     * Strictly validate an uploaded file before any persistence or transaction.
     * Checks upload transport, file size, finfo MIME, image integrity, and filename safety.
     *
     * @param array $file $_FILES item
     * @param string $documentType Must be in ALLOWED_DOCUMENT_TYPES
     * @return array ['success' => bool, 'error' => ?string, 'doc' => ?array]
     */
    public function validateUpload(array $file, string $documentType): array
    {
        // 1. Verify document type is supported by schema
        if (!in_array($documentType, self::ALLOWED_DOCUMENT_TYPES, true)) {
            return [
                'success' => false,
                'error'   => __('req_err_doc_invalid_type', 'نوع المستند غير مدعوم.'),
            ];
        }

        // 2. Transport & Upload Error Check
        if (!isset($file['error']) || !is_int($file['error'])) {
            return [
                'success' => false,
                'error'   => __('upload_failed_generic', 'فشل رفع الملف، يرجى المحاولة مرة أخرى.'),
            ];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => __('req_err_doc_too_large', 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).'),
                UPLOAD_ERR_PARTIAL                        => __('upload_failed_partial', 'تم رفع الملف جزئياً فقط، يرجى إعادة المحاولة.'),
                UPLOAD_ERR_NO_FILE                        => __('upload_failed_no_file', 'لم يتم اختيار أي ملف للرفع.'),
                default                                   => __('upload_failed_generic', 'فشل رفع الملف، يرجى المحاولة مرة أخرى.'),
            };

            return [
                'success' => false,
                'error'   => $errorMsg,
            ];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (empty($tmpPath) || !is_uploaded_file($tmpPath)) {
            return [
                'success' => false,
                'error'   => __('upload_failed_generic', 'فشل التحقق من أمان الملف المرفوع.'),
            ];
        }

        // 3. File Size Validation (Max 5 MB)
        $fileSize = (int)($file['size'] ?? 0);
        $realSize = @filesize($tmpPath);

        if ($fileSize <= 0 || $realSize === false || $realSize <= 0) {
            return [
                'success' => false,
                'error'   => __('req_err_doc_empty_file', 'الملف المرفوع فارغ ولا يحتوي على بيانات.'),
            ];
        }

        if ($fileSize > self::MAX_FILE_SIZE_BYTES || $realSize > self::MAX_FILE_SIZE_BYTES) {
            return [
                'success' => false,
                'error'   => __('req_err_doc_too_large', 'حجم الملف يتجاوز الحد الأقصى المسموح به (5 ميجابايت).'),
            ];
        }

        // 4. Strict Server-Side MIME Detection via finfo (Never trust extension or client Content-Type)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $realMime = strtolower(trim((string)$realMime));

        if (!isset(self::ALLOWED_MIMES[$realMime])) {
            return [
                'success' => false,
                'error'   => __('req_err_doc_invalid_mime', 'صيغة الملف غير مدعومة. يسمح فقط بملفات PDF والصور (JPG, PNG, WEBP).'),
            ];
        }

        $safeExtension = self::ALLOWED_MIMES[$realMime];

        // 5. Deep Content Verification
        if (str_starts_with($realMime, 'image/')) {
            // Secondary image structure verification: blocks polyglots and SVGs
            $imgInfo = @getimagesize($tmpPath);
            if (!$imgInfo || empty($imgInfo[0]) || empty($imgInfo[1])) {
                return [
                    'success' => false,
                    'error'   => __('upload_invalid_image_type', 'الملف المرفوع ليس صورة صالحة أو يحتوي على بيانات تالفة.'),
                ];
            }
        } elseif ($realMime === 'application/pdf') {
            // Verify PDF header magic bytes (%PDF-)
            $handle = @fopen($tmpPath, 'rb');
            if ($handle) {
                $header = fread($handle, 5);
                fclose($handle);
                if ($header !== '%PDF-') {
                    return [
                        'success' => false,
                        'error'   => __('req_err_doc_invalid_pdf', 'ملف PDF المرفوع غير صالح أو تالف.'),
                    ];
                }
            }
        }

        // 6. Sanitize original filename for safe database display (schema VARCHAR(150))
        $rawClientName = (string)($file['name'] ?? 'document.' . $safeExtension);
        $cleanBasename = basename($rawClientName);
        $sanitizedName = preg_replace('/[^\p{L}\p{N}_\-\.\s]/u', '_', $cleanBasename);
        $sanitizedName = preg_replace('/\s+/', ' ', trim($sanitizedName));
        if (mb_strlen($sanitizedName) > 140) {
            $extPart = '.' . $safeExtension;
            $sanitizedName = mb_substr($sanitizedName, 0, 140 - mb_strlen($extPart)) . $extPart;
        }
        if (empty($sanitizedName) || $sanitizedName === '.' . $safeExtension) {
            $sanitizedName = 'document_' . time() . '.' . $safeExtension;
        }

        $sizeKb = (int)ceil($realSize / 1024);
        if ($sizeKb < 1) {
            $sizeKb = 1;
        }

        return [
            'success' => true,
            'doc'     => [
                'document_type' => $documentType,
                'tmp_name'      => $tmpPath,
                'file_name'     => $sanitizedName,
                'file_size_kb'  => $sizeKb,
                'mime'          => $realMime,
                'ext'           => $safeExtension,
            ],
        ];
    }

    /**
     * Store validated uploaded file into the canonical application storage location.
     * Canonical directory: website/uploads/requests/documents/
     * Stored relative path: uploads/requests/documents/request_{requestId}_{randomHex}.{ext}
     *
     * @param int $requestId
     * @param string $tmpPath
     * @param string $extension
     * @return array ['disk_path' => string, 'relative_path' => string]
     * @throws RuntimeException If directory cannot be created or move fails
     */
    public function storeFile(int $requestId, string $tmpPath, string $extension): array
    {
        $targetDirectory = uploads_path('requests/documents');

        if (!is_dir($targetDirectory)) {
            if (!@mkdir($targetDirectory, 0755, true) && !is_dir($targetDirectory)) {
                throw new RuntimeException(__('upload_failed_save', 'فشل إنشاء مجلد التخزين للمستندات.'));
            }
        }

        $canonicalDir = realpath($targetDirectory);
        if (!$canonicalDir) {
            throw new RuntimeException(__('upload_failed_save', 'تعذر الوصول إلى مجلد المستندات.'));
        }

        // Generate cryptographically safe randomized filename: request_{requestId}_{randomHex}.{ext}
        $randomHex = bin2hex(random_bytes(12));
        $safeFileName = 'request_' . (int)$requestId . '_' . $randomHex . '.' . strtolower($extension);

        $destinationDiskPath = $canonicalDir . DIRECTORY_SEPARATOR . $safeFileName;

        // Verify directory containment: prevent path traversal
        $prefix = rtrim($canonicalDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($destinationDiskPath, $prefix)) {
            throw new RuntimeException(__('upload_failed_generic', 'محاولة وصول غير مصرح بها إلى مسار التخزين.'));
        }

        if (!is_uploaded_file($tmpPath) || !move_uploaded_file($tmpPath, $destinationDiskPath)) {
            throw new RuntimeException(__('upload_failed_save', 'تعذر حفظ المستند في وحدة التخزين.'));
        }

        // Relative path suitable for database storage and compatible with Admin viewer
        $relativePath = 'uploads/requests/documents/' . $safeFileName;

        return [
            'disk_path'     => $destinationDiskPath,
            'relative_path' => $relativePath,
            'file_name'     => $safeFileName,
        ];
    }

    /**
     * Delete files from disk as a compensation strategy when a database transaction fails.
     * Prevents orphan files on disk.
     *
     * @param array $diskPaths Array of absolute filesystem paths
     * @return void
     */
    public function cleanupFiles(array $diskPaths): void
    {
        foreach ($diskPaths as $path) {
            if (!empty($path) && is_string($path) && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Retrieve documents for a request strictly enforcing requester ownership.
     *
     * @param int $requestId
     * @param int $requesterId
     * @return array
     */
    public function getDocumentsForRequest(int $requestId, int $requesterId): array
    {
        return $this->documentRepo->findByRequestIdAndRequester($requestId, $requesterId);
    }
}
