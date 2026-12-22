<?php
declare(strict_types=1);

// Execute uma vez após atualizar uma instalação que já possua PDFs em assets/pdfs:
// php scripts/migrate_private_pdfs.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Acesso permitido somente pela linha de comando.\n");
}

require_once __DIR__ . '/../DAO/Connection.php';
require_once __DIR__ . '/../DAO/PrivateStorage.php';

$publicDirectory = dirname(__DIR__) . '/assets/pdfs/';
$privateDirectory = private_pdf_storage_directory();

if (!is_dir($privateDirectory)
    && !mkdir($privateDirectory, 0750, true)
    && !is_dir($privateDirectory)) {
    fwrite(STDERR, "Não foi possível criar o diretório privado de PDFs.\n");
    exit(1);
}

$query = $con->query("SELECT DISTINCT file FROM books WHERE file IS NOT NULL AND file <> ''");
$files = $query->fetchAll(PDO::FETCH_COLUMN);

// Also move orphaned legacy PDFs that are no longer referenced by a book row.
$legacyFiles = is_dir($publicDirectory) ? glob($publicDirectory . '*') : [];
foreach ($legacyFiles ?: [] as $legacyPath) {
    if (is_file($legacyPath) && strtolower(pathinfo($legacyPath, PATHINFO_EXTENSION)) === 'pdf') {
        $files[] = basename($legacyPath);
    }
}
$files = array_values(array_unique($files));
$moved = 0;
$missing = [];

foreach ($files as $storedName) {
    $name = basename((string) $storedName);
    if ($name === '' || $name !== (string) $storedName) {
        $missing[] = (string) $storedName . ' (nome inválido)';
        continue;
    }

    $source = $publicDirectory . $name;
    $destination = $privateDirectory . $name;

    if (is_file($destination)) {
        continue;
    }

    if (!is_file($source)) {
        $missing[] = $name;
        continue;
    }

    if (!rename($source, $destination)) {
        $missing[] = $name . ' (falha ao mover)';
        continue;
    }

    $moved++;
}

echo "PDFs movidos para armazenamento privado: {$moved}\n";
if ($missing !== []) {
    fwrite(STDERR, "Arquivos não migrados:\n - " . implode("\n - ", $missing) . "\n");
    exit(2);
}
