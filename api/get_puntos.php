<?php
require_once '../db_config.php';

header('Content-Type: application/json');

$puntos = [
    [
        'id_punto' => 1,
        'nombre' => 'Comisaría Centro Histórico',
        'id_tipo' => 1,
        'tipo_nombre' => 'Policía',
        'direccion' => 'Av. 10 de Agosto N23-45, Centro Histórico',
        'latitud' => -0.2181,
        'longitud' => -78.5087,
        'telefono' => '022555555',
        'horario_atencion' => '24/7',
        'descripcion' => 'Comisaría principal del centro histórico con patrullaje constante.',
        'calificacion' => 4.5,
        'reseñas' => 12,
        'distancia_km' => 2.3
    ],
    [
        'id_punto' => 2,
        'nombre' => 'Hospital Metropolitano',
        'id_tipo' => 2,
        'tipo_nombre' => 'Hospital',
        'direccion' => 'Av. Mariana de Jesús Oe7-99',
        'latitud' => -0.1974,
        'longitud' => -78.4935,
        'telefono' => '022666666',
        'horario_atencion' => '24/7',
        'descripcion' => 'Hospital de referencia con servicio de urgencias 24 horas.',
        'calificacion' => 4.7,
        'reseñas' => 25,
        'distancia_km' => 1.8
    ],
    [
        'id_punto' => 3,
        'nombre' => 'Estación de Bomberos Sur',
        'id_tipo' => 3,
        'tipo_nombre' => 'Bomberos',
        'direccion' => 'Av. Maldonado S12-345, Quitumbe',
        'latitud' => -0.2456,
        'longitud' => -78.5213,
        'telefono' => '022777777',
        'horario_atencion' => '24/7',
        'descripcion' => 'Estación de bomberos zona sur con equipo especializado.',
        'calificacion' => 4.3,
        'reseñas' => 8,
        'distancia_km' => 4.1
    ],
    [
        'id_punto' => 4,
        'nombre' => 'Centro de Emergencias 911 Norte',
        'id_tipo' => 4,
        'tipo_nombre' => 'Centro de Atención',
        'direccion' => 'Av. América N34-567',
        'latitud' => -0.1723,
        'longitud' => -78.4852,
        'telefono' => '911',
        'horario_atencion' => '24/7',
        'descripcion' => 'Centro de coordinación de emergencias zona norte.',
        'calificacion' => 4.6,
        'reseñas' => 15,
        'distancia_km' => 3.2
    ],
    [
        'id_punto' => 5,
        'nombre' => 'Hospital del IESS',
        'id_tipo' => 2,
        'tipo_nombre' => 'Hospital',
        'direccion' => 'Av. 6 de Diciembre N45-678',
        'latitud' => -0.1654,
        'longitud' => -78.4763,
        'telefono' => '022999999',
        'horario_atencion' => '24/7',
        'descripcion' => 'Hospital del Instituto Ecuatoriano de Seguridad Social.',
        'calificacion' => 4.4,
        'reseñas' => 18,
        'distancia_km' => 2.8
    ]
];

// Simular cálculo de distancias si se envían coordenadas
if (isset($_GET['lat']) && isset($_GET['lng'])) {
    $lat = floatval($_GET['lat']);
    $lng = floatval($_GET['lng']);
    
    foreach ($puntos as &$punto) {
        // Calcular distancia aproximada
        $punto['distancia_km'] = round(sqrt(pow($lat - $punto['latitud'], 2) + pow($lng - $punto['longitud'], 2)) * 111, 1);
    }
}

echo json_encode($puntos);
?>