<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

if (!isset($_SESSION['usuario']['id']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    die("Acceso denegado");
}

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Total de cancelaciones
$sql_total = "SELECT 
    COUNT(*) as total_cancelaciones,
    (SELECT COUNT(*) FROM cita WHERE DATE(fechayhora_cita) BETWEEN ? AND ?) as total_citas
FROM cita
WHERE estado_cita = 'Cancelada'
AND DATE(fechayhora_cita) BETWEEN ? AND ?";

$stmt = $conn->prepare($sql_total);
$stmt->bind_param("ssss", $fecha_inicio, $fecha_fin, $fecha_inicio, $fecha_fin);
$stmt->execute();
$totales = $stmt->get_result()->fetch_assoc();
$stmt->close();

$porcentaje_cancelacion = ($totales['total_citas'] > 0) 
    ? ($totales['total_cancelaciones'] / $totales['total_citas']) * 100 
    : 0;

// Clientes que cancelan con mayor frecuencia
$sql_clientes = "SELECT 
    CONCAT(cl.nombre_cliente, ' ', cl.apellido_cliente) as cliente,
    cl.tel_cliente,
    cl.correo_cliente,
    COUNT(*) as veces_cancelado,
    (SELECT COUNT(*) FROM cita WHERE id_cliente_cita = cl.id_cliente) as total_citas_cliente
FROM cita c
JOIN cliente cl ON c.id_cliente_cita = cl.id_cliente
WHERE c.estado_cita = 'Cancelada'
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?
GROUP BY cl.id_cliente
HAVING veces_cancelado > 1
ORDER BY veces_cancelado DESC
LIMIT 15";

$stmt = $conn->prepare($sql_clientes);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$clientes_cancelan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Cancelaciones por mes
$sql_meses = "SELECT 
    DATE_FORMAT(fechayhora_cita, '%Y-%m') as mes,
    COUNT(*) as num_cancelaciones
FROM cita
WHERE estado_cita = 'Cancelada'
AND DATE(fechayhora_cita) BETWEEN ? AND ?
GROUP BY DATE_FORMAT(fechayhora_cita, '%Y-%m')
ORDER BY mes ASC";

$stmt = $conn->prepare($sql_meses);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$cancelaciones_mes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Servicios más cancelados
$sql_servicios = "SELECT 
    s.nombre_servicio,
    COUNT(*) as veces_cancelado
FROM cita c
JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
WHERE c.estado_cita = 'Cancelada'
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?
GROUP BY s.id_servicio
ORDER BY veces_cancelado DESC";

$stmt = $conn->prepare($sql_servicios);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$servicios_cancelados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Días con más cancelaciones
$sql_dias = "SELECT 
    DAYNAME(fechayhora_cita) as dia_semana,
    COUNT(*) as num_cancelaciones
FROM cita
WHERE estado_cita = 'Cancelada'
AND DATE(fechayhora_cita) BETWEEN ? AND ?
GROUP BY DAYNAME(fechayhora_cita)
ORDER BY num_cancelaciones DESC";

$stmt = $conn->prepare($sql_dias);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$dias_cancelacion = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$dias_es = [
    'Monday' => 'Lunes',
    'Tuesday' => 'Martes',
    'Wednesday' => 'Miércoles',
    'Thursday' => 'Jueves',
    'Friday' => 'Viernes',
    'Saturday' => 'Sábado',
    'Sunday' => 'Domingo'
];

foreach ($dias_cancelacion as &$dia) {
    $dia['dia_semana'] = $dias_es[$dia['dia_semana']] ?? $dia['dia_semana'];
}

// Crear PDF
class MYPDF extends TCPDF {
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(244, 67, 54);
        $this->Cell(0, 15, ' DivinaCita - Informe de Cancelaciones', 0, false, 'C');
        $this->Ln(10);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
}

$pdf = new MYPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator('DivinaCita');
$pdf->SetTitle('Informe de Cancelaciones');
$pdf->SetMargins(15, 30, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Período
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 8, 'Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1);
$pdf->Ln(5);

// Resumen general
$pdf->SetFillColor(244, 67, 54);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'RESUMEN GENERAL', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(255, 235, 238);
$pdf->SetFont('helvetica', 'B', 10);

$pdf->Cell(90, 8, 'Total de Cancelaciones:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, $totales['total_cancelaciones'], 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Total de Citas en el Período:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, $totales['total_citas'], 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Tasa de Cancelación:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$color_tasa = $porcentaje_cancelacion > 20 ? [255, 205, 210] : [255, 235, 238];
$pdf->SetFillColor($color_tasa[0], $color_tasa[1], $color_tasa[2]);
$pdf->Cell(90, 8, number_format($porcentaje_cancelacion, 1) . '%', 1, 1, 'R', true);

$pdf->Ln(10);

// Clientes que cancelan frecuentemente
$pdf->SetFillColor(244, 67, 54);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'CLIENTES QUE CANCELAN CON MAYOR FRECUENCIA', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(255, 235, 238);
$pdf->Cell(65, 7, 'Cliente', 1, 0, 'L', true);
$pdf->Cell(30, 7, 'Teléfono', 1, 0, 'C', true);
$pdf->Cell(35, 7, 'Cancelaciones', 1, 0, 'C', true);
$pdf->Cell(50, 7, '% de sus Citas', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 7);
$fill = false;
foreach ($clientes_cancelan as $cliente) {
    $porcentaje_cliente = ($cliente['total_citas_cliente'] > 0) 
        ? ($cliente['veces_cancelado'] / $cliente['total_citas_cliente']) * 100 
        : 0;
    
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 235 : 245, $fill ? 235 : 245);
    $pdf->Cell(65, 6, substr($cliente['cliente'], 0, 30), 1, 0, 'L', true);
    $pdf->Cell(30, 6, $cliente['tel_cliente'], 1, 0, 'C', true);
    $pdf->Cell(35, 6, $cliente['veces_cancelado'] . ' veces', 1, 0, 'C', true);
    $pdf->Cell(50, 6, number_format($porcentaje_cliente, 1) . '%', 1, 1, 'C', true);
    $fill = !$fill;
}

if (empty($clientes_cancelan)) {
    $pdf->SetFont('helvetica', 'I', 9);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 8, 'No hay clientes con múltiples cancelaciones', 1, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
}

$pdf->Ln(10);

// Servicios más cancelados
$pdf->SetFillColor(244, 67, 54);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'SERVICIOS MÁS CANCELADOS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(255, 235, 238);
$pdf->Cell(130, 8, 'Servicio', 1, 0, 'L', true);
$pdf->Cell(50, 8, 'Cancelaciones', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($servicios_cancelados as $servicio) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 235 : 245, $fill ? 235 : 245);
    $pdf->Cell(130, 7, $servicio['nombre_servicio'], 1, 0, 'L', true);
    $pdf->Cell(50, 7, $servicio['veces_cancelado'], 1, 1, 'C', true);
    $fill = !$fill;
}

$pdf->Ln(10);

// Días con más cancelaciones
$pdf->SetFillColor(244, 67, 54);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'DÍAS CON MÁS CANCELACIONES', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(255, 235, 238);
$pdf->Cell(90, 8, 'Día de la Semana', 1, 0, 'L', true);
$pdf->Cell(90, 8, 'Cancelaciones', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($dias_cancelacion as $dia) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 235 : 245, $fill ? 235 : 245);
    $pdf->Cell(90, 7, $dia['dia_semana'], 1, 0, 'L', true);
    $pdf->Cell(90, 7, $dia['num_cancelaciones'], 1, 1, 'C', true);
    $fill = !$fill;
}

// Pie del documento
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s') . ' (hora Colombia)', 0, 1, 'R');
$pdf->Cell(0, 5, 'Usuario: ' . $_SESSION['usuario']['correo'], 0, 1, 'R');

$pdf->Output('Informe_Cancelaciones_' . date('Y-m-d') . '.pdf', 'I');
?>