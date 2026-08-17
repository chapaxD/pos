<?php
header('Content-Type: text/plain');

echo "--- PRUEBA DE CONEXIÓN POSTGRESQL ---\n";

// 1. Verificar extensiones
echo "Buscando driver pdo_pgsql... ";
if (extension_loaded('pdo_pgsql')) {
    echo "¡ENCONTRADO!\n";
} else {
    echo "NO ENCONTRADO. Por favor habilita 'extension=pdo_pgsql' en tu php.ini y reinicia WAMP.\n";
}

// 2. Intentar conexión usando las funciones del sistema
include_once 'funciones.php';

echo "Intentando conectar con las credenciales de funciones.php... ";
try {
    $bd = conectarBD();
    echo "¡CONECTADO CON ÉXITO!\n";
    
    // 3. Prueba de consulta básica
    echo "Probando consulta básica (obtener versión)... ";
    $version = $bd->query("SELECT version()")->fetchColumn();
    echo "Versión de PostgreSQL: $version\n";
    
    // 4. Prueba de esquema
    echo "Verificando tabla 'usuarios'... ";
    $tabla = $bd->query("SELECT EXISTS (SELECT FROM information_schema.tables WHERE table_name = 'usuarios')")->fetchColumn();
    if ($tabla) {
        echo "¡TABLA ENCONTRADA!\n";
    } else {
        echo "TABLA NO ENCONTRADA. Asegúrate de haber importado pos.sql en la base de datos correcta.\n";
    }

} catch (Exception $e) {
    echo "ERROR DE CONEXIÓN: " . $e->getMessage() . "\n";
    echo "\nRevisa que:\n";
    echo "1. El host, puerto, dbname, usuario y contraseña en funciones.php sean correctos.\n";
    echo "2. El servicio de PostgreSQL esté corriendo.\n";
    echo "3. El Firewall no esté bloqueando el puerto 5432.\n";
}
