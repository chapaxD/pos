<?php

/**
 * ARCHIVO CENTRAL DE FUNCIONES (REFACCIONADO)
 * Este archivo ahora actúa como un cargador de módulos para mantener la
 * compatibilidad con el resto del sistema mientras se utiliza una 
 * arquitectura modular y segura.
 */

// 1. Configuración de Zona Horaria
date_default_timezone_set('America/La_Paz');

// 2. Cargar Núcleo de Base de Datos y Variables de Entorno
require_once __DIR__ . '/core/Database.php';

// 3. Cargar Módulos de Lógica
require_once __DIR__ . '/modules/configuracion.php';
require_once __DIR__ . '/modules/productos.php';
require_once __DIR__ . '/modules/ventas.php';
require_once __DIR__ . '/modules/cotizaciones.php';
require_once __DIR__ . '/modules/apartados.php';
require_once __DIR__ . '/modules/usuarios.php';
require_once __DIR__ . '/modules/clientes.php';
require_once __DIR__ . '/modules/roles_permisos.php';
require_once __DIR__ . '/modules/logs.php';
require_once __DIR__ . '/modules/cajas.php';
require_once __DIR__ . '/modules/proveedores.php';
require_once __DIR__ . '/modules/compras.php';

// Fin del cargador. 
// Todas las funciones originales ahora residen en sus respectivos módulos.