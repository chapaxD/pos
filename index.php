<?php
$distPath = __DIR__ . '/dist';
$requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$filePath = $distPath . $requestPath;

if (file_exists($filePath) && !is_dir($filePath)) {
    // Servir el archivo estático solicitado
    $mimeType = mime_content_type($filePath);
    header('Content-Type: ' . $mimeType);
    readfile($filePath);
    exit;
} else {
    // Servir 'index.html' para cualquier otra solicitud (manejo del enrutamiento de Vue)
    include $distPath . '/index.html';
}
