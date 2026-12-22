<?php
declare(strict_types=1);

/**
 * Returns the private PDF directory, outside the configured web document root.
 * LIVRARIA_PRIVATE_STORAGE_DIR can override the parent storage directory.
 */
function private_pdf_storage_directory(): string
{
    $configuredDirectory = getenv('LIVRARIA_PRIVATE_STORAGE_DIR');
    if ($configuredDirectory !== false && trim($configuredDirectory) !== '') {
        return rtrim($configuredDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR;
    }

    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if (is_string($documentRoot) && $documentRoot !== '') {
        $resolvedDocumentRoot = realpath($documentRoot);
        if ($resolvedDocumentRoot !== false) {
            return dirname($resolvedDocumentRoot)
                . DIRECTORY_SEPARATOR . 'private_uploads'
                . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR;
        }
    }

    // CLI fallback for setup/migration commands in the repository layout.
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
        . 'private_uploads' . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR;
}
