<?php
include_once 'funciones.php';
include_once 'encabezado.php';

asegurarTablaInventarioInicial();
$costoHistorico = sqlCostoHistoricoEnFecha('p', 'pv', 'v');

$sql = "
SELECT 
    pv.id AS id_proceso, -- ID del registro en la tabla productos_vendidos
    pv.idproducto AS articulo_id, -- ID del producto asociado
    pv.cantidad, -- Cantidad de productos vendidos
    pv.precio AS precio_unitario, -- Precio unitario del producto
    (pv.cantidad * pv.precio) AS total, -- Total calculado (cantidad * precio unitario)
    pv.tipo AS accion, -- Tipo de acción ('venta', 'apartado', etc.)
    v.fecha AS fecha_salida, -- Fecha de la venta desde la tabla ventas
    p.nombre AS nombre_producto, -- Nombre del producto desde la tabla productos
    ({$costoHistorico}) AS costo_historico,
    COALESCE((
        SELECT MAX(co.fecha)
        FROM detalle_compras dc
        INNER JOIN compras co ON co.id = dc.idcompra
        WHERE dc.idproducto = pv.idproducto AND co.fecha <= v.fecha
    ), p.fecha_entrada) AS fecha_entrada_estimada,
    c.nombrecategoria AS categoria, -- Categoría del producto
    m.nombremarca AS marca -- Marca del producto
FROM 
    productos_vendidos pv
JOIN 
    productos p ON pv.idproducto = p.id -- Unimos para obtener detalles del producto
LEFT JOIN 
    categorias c ON p.categoria = c.id -- Categoría del producto
LEFT JOIN 
    marcas m ON p.marca = m.id -- Marca del producto
LEFT JOIN 
    ventas v ON pv.idreferencia = v.id AND pv.tipo = 'venta'; -- Fecha de venta, solo si es tipo 'venta'
";

// Ejecutar la consulta
$result = selectQuery($sql);

// Verificar si hay resultados
if (empty($result)) {
    echo json_encode(['error' => 'No data found']);
    exit();
}

// Inicializar arrays
$inventoryDuration = [];
$profitData = [];
$salesData = [];
$articleNames = [];

// Procesar resultados
foreach ($result as $row) {
    // Verifica si existe una fecha de venta válida
    if (!empty($row->fecha_salida)) {
        $date = new DateTime($row->fecha_salida);

        $article = $row->articulo_id;
        $quantity = (float)$row->cantidad;
        // Costo promedio ponderado de las compras existentes al momento de vender.
        // Evita que una reposición nueva altere la utilidad de ventas pasadas.
        $precioCompra = (float)$row->costo_historico;
        $precioVenta = (float)$row->precio_unitario;
        $gananciaPorUnidad = $precioVenta - $precioCompra;
        $gananciaTotal = $gananciaPorUnidad * $quantity;

        // Guardar el nombre del artículo
        $articleNames[$article] = $row->nombre_producto;

        // Calcular duración basada en la fecha de entrada y la fecha de venta
        if (!empty($row->fecha_entrada_estimada)) {
            $entrada = new DateTime($row->fecha_entrada_estimada);
            $salida = $date;
            $duration = $entrada->diff($salida)->days;

            // Guardar la duración si es válida
            if ($duration >= 0) {
                $inventoryDuration[$article]['duraciones'][] = $duration;
            }
        }

        // Inicializar datos de ganancia
        if (!isset($profitData[$article])) {
            $profitData[$article] = [
                'price' => $precioVenta,
                'quantity' => 0,
                'gananciaTotal' => 0,
                'costoTotal' => 0,
                'ingresoTotal' => 0,
            ];
        }
        $profitData[$article]['quantity'] += $quantity;
        $profitData[$article]['gananciaTotal'] += $gananciaTotal;
        $profitData[$article]['costoTotal'] += $precioCompra * $quantity;
        $profitData[$article]['ingresoTotal'] += $precioVenta * $quantity;

        // Calcular rentabilidad estándar
        $profitData[$article]['rentabilidad'] = $profitData[$article]['costoTotal'] > 0 
            ? ($profitData[$article]['gananciaTotal'] / $profitData[$article]['costoTotal']) * 100
            : 0;

        // Registrar la venta
        if (!isset($salesData[$article])) {
            $salesData[$article] = [];
        }
        $salesData[$article][] = ['date' => $date->format('Y-m-d'), 'quantity' => $quantity];
    }
}

// Calcular duración promedio y rentabilidad ajustada
foreach ($inventoryDuration as $article => &$data) {
    if (!empty($data['duraciones'])) {
        $data['promedio'] = array_sum($data['duraciones']) / count($data['duraciones']);
    }
    
    // Penalizar rentabilidad si el tiempo promedio en inventario es mayor a 30 días
    $adjustedRentabilidad = $profitData[$article]['rentabilidad'];
    if (isset($data['promedio']) && $data['promedio'] > 30) {
        $adjustedRentabilidad *= 0.9; // Reducir rentabilidad en un 10%
    }
    $profitData[$article]['adjustedRentabilidad'] = $adjustedRentabilidad;
}

// Convertir a camelCase
function toCamelCase($array) {
    $camelCaseArray = [];
    foreach ($array as $key => $value) {
        $camelCaseKey = lcfirst(str_replace('_', '', ucwords($key, '_')));
        $camelCaseArray[$camelCaseKey] = is_array($value) ? toCamelCase($value) : $value;
    }
    return $camelCaseArray;
}

// Preparar datos en camelCase
$camelCaseData = [
    'inventoryDuration' => toCamelCase($inventoryDuration),
    'profitData' => toCamelCase($profitData),
    'salesData' => toCamelCase($salesData),
    'articleNames' => toCamelCase($articleNames),
];

// Devolver datos como JSON
header('Content-Type: application/json');
echo json_encode($camelCaseData);
exit();
?>
