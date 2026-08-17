<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

// Cargar variables de entorno
$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

/**
 * Función para conectar a la base de datos usando variables de entorno
 */
function conectarBD() {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $port = $_ENV['DB_PORT'] ?? '5432';
    $db   = $_ENV['DB_NAME'] ?? 'pos';
    $user = $_ENV['DB_USER'] ?? 'postgres';
    $pass = $_ENV['DB_PASS'] ?? '';

    $options = [
        \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
        \PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    try {
        $pdo = new \PDO($dsn, $user, $pass, $options);
        $pdo->exec("SET TIME ZONE 'America/La_Paz'");
        return $pdo;
    } catch (\PDOException $e) {
        throw new \PDOException($e->getMessage(), (int)$e->getCode());
    }
}

/**
 * Helpers globales para consultas SQL (manteniendo compatibilidad)
 */

function insertar($sql, $parametros) {
    $db = conectarBD();
    $stmt = $db->prepare($sql);
    $stmt->execute($parametros);
    return $db->lastInsertId();
}

function editar($sql, $parametros) {
    $db = conectarBD();
    $stmt = $db->prepare($sql);
    return $stmt->execute($parametros);
}

function eliminar($sql, $parametros) {
    return editar($sql, $parametros);
}

function selectRegresandoObjeto($sql, $parametros = []) {
    $db = conectarBD();
    $stmt = $db->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetch();
}

function selectRegresandoVariosObjetos($sql, $parametros) {
    $db = conectarBD();
    $stmt = $db->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetchAll();
}

/**
 * Para compatibilidad con algunos archivos antiguos
 */
function selectQuery($sentencia){
	$bd = conectarBD();
	$sql = $bd->query($sentencia);
	return $sql->fetchAll();
}

function selectPrepare($sentencia, $parametros){
	$bd = conectarBD();
	$sql = $bd->prepare($sentencia);
	$sql->execute($parametros);
	return $sql->fetchAll();
}

function ejecutarSentencia($sql, $parametros) {
    try {
        $bd = conectarBD();
        $sentencia = $bd->prepare($sql);
        return $sentencia->execute($parametros);
    } catch (\PDOException $e) {
        error_log("Error en la consulta: " . $e->getMessage());
        return false;
    }
}

function obtenerUltimoId($tabla){
	$bd = conectarBD();
	$sql = $bd->query("SELECT id FROM ".  $tabla ." ORDER BY id DESC LIMIT 1");
	$resultado = $sql->fetch();
    return $resultado ? $resultado->id : null;
}
