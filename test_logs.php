<?php
require_once __DIR__ . '/api/funciones.php';

// Iniciamos sesión manualmente para la prueba
$_SESSION['idUsuario'] = 1;

echo "Probando registro de log..." . PHP_EOL;
$resultado = registrarLog("TEST ACCION", "Detalle de prueba desde script de verificación");

if ($resultado) {
    echo "Log registrado exitosamente." . PHP_EOL;
} else {
    echo "Fallo al registrar log." . PHP_EOL;
}

// Consultar los logs
$logs = obtenerLogsRecientes(5);
foreach ($logs as $log) {
    echo "[{$log->fecha}] {$log->usuario}: {$log->accion} - {$log->detalles}" . PHP_EOL;
}
