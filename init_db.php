<?php
require_once 'db_config.php';

echo "<h2>Inicialización de Base de Datos Quito Seguro</h2>";

$conn = getDBConnection();

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Insertar tipos de puntos seguros si no existen
$tipos = [
    ['Policía', 'Estación de Policía Nacional', 'fa-shield-alt'],
    ['Hospital', 'Hospital o centro de salud', 'fa-hospital'],
    ['Bomberos', 'Estación de bomberos', 'fa-fire-extinguisher'],
    ['Centro de Atención', 'Centro de atención de emergencias', 'fa-first-aid']
];

foreach ($tipos as $tipo) {
    $sql = "INSERT IGNORE INTO tipos_punto_seguro (nombre_tipo, descripcion, icono) 
            VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $tipo[0], $tipo[1], $tipo[2]);
    $stmt->execute();
    echo "<p>Tipo '$tipo[0]' insertado/verificado</p>";
}
$puntos = [
    ['Comisaría Centro', 1, 'Av. 10 de Agosto N23-45', -0.2181, -78.5087, '022555555', '24/7', 'Comisaría principal del centro histórico'],
    ['Hospital Metropolitano', 2, 'Av. Mariana de Jesús Oe7-99', -0.1974, -78.4935, '022666666', '24/7', 'Hospital de referencia'],
    ['Estación de Bomberos Sur', 3, 'Av. Maldonado S12-345', -0.2456, -78.5213, '022777777', '24/7', 'Estación de bomberos zona sur'],
    ['Centro de Emergencias 911', 4, 'Av. Amazonas N12-345', -0.1897, -78.4971, '911', '24/7', 'Centro de coordinación de emergencias'],
    ['Comisaría Norte', 1, 'Av. América N34-567', -0.1723, -78.4852, '022888888', '24/7', 'Comisaría zona norte'],
    ['Hospital del IESS', 2, 'Av. 6 de Diciembre N45-678', -0.1654, -78.4763, '022999999', '24/7', 'Hospital del IESS'],
    ['Estación de Bomberos Norte', 3, 'Av. Gaspar de Villarroel N56-789', -0.1543, -78.4674, '022000000', '24/7', 'Estación de bomberos zona norte']
];

foreach ($puntos as $punto) {
    $sql = "INSERT IGNORE INTO puntos_seguros (nombre, id_tipo, direccion, latitud, longitud, telefono, horario_atencion, descripcion) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sisddsss", $punto[0], $punto[1], $punto[2], $punto[3], $punto[4], $punto[5], $punto[6], $punto[7]);
    $stmt->execute();
    echo "<p>Punto '$punto[0]' insertado/verificado</p>";
}

$test_email = "admin@quito-seguro.com";
$password_hash = password_hash("admin123", PASSWORD_DEFAULT);

$sql = "INSERT IGNORE INTO usuarios (correo, contrasena_hash, nombre_completo, telefono) 
        VALUES (?, ?, 'Administrador', '0991234567')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $test_email, $password_hash);
$stmt->execute();

echo "<p>Usuario de prueba '$test_email' con contraseña 'admin123' creado/verificado</p>";

echo "<h3 style='color: green;'>✅ Base de datos inicializada exitosamente</h3>";
echo "<p><a href='test_db.php'>Probar conexión</a></p>";

$conn->close();
?>