<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

if (!isset($_SESSION['usuario']['id']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    die("Acceso denegado");
}

$periodo = $_GET['periodo'] ?? 'mes';

// Calcular fechas según período
switch ($periodo) {
    case 'mes':
        $fecha_inicio = date('Y-m-d', strtotime('-1 month'));
        $titulo_periodo = 'Último mes';
        break;
    case 'trimestre':
        $fecha_inicio = date('Y-m-d', strtotime('-3 months'));
        $titulo_periodo = 'Último trimestre';
        break;
    case 'anio':
        $fecha_inicio = date('Y-m-d', strtotime('-1 year'));
        $titulo_periodo = 'Último año';
        break;
    case 'todo':
    default:
        $fecha_inicio = '2020-01-01';
        $titulo_periodo = 'Todo el tiempo';
}

$fecha_fin = date('Y-m-d');

// Clientes más frecuentes
$sql_frecuentes = "SELECT 
    CONCAT(cl.nombre_cliente, ' ', cl.apellido_cliente) as cliente,
    cl.tel_cliente,
    cl.correo_cliente,
    COUNT(c.id_cita) as total_citas,
    SUM(p.monto_pago) as total_gastado,
    MAX(c.fechayhora_cita) as ultima_cita
FROM cliente cl
JOIN cita c ON cl.id_cliente = c.id_cliente_cita
JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE DATE(c.fechayhora_cita) BETWEEN ? AND ?
AND c.estado_cita != 'Cancelada'
GROUP BY cl.id_cliente
ORDER BY total_citas DESC
LIMIT 20";

$stmt = $conn->prepare($sql_frecuentes);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$clientes_frecuentes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Servicios más solicitados por cliente
$sql_servicios = "SELECT 
    s.nombre_servicio,
    COUNT(*) as veces_solicitado
FROM cita c
JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
WHERE DATE(c.fechayhora_cita) BETWEEN ? AND ?
AND c.estado_cita != 'Cancelada'
GROUP BY s.id_servicio
ORDER BY veces_solicitado DESC";

$stmt = $conn->prepare($sql_servicios);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$servicios_populares = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Estadísticas generales
$sql_stats = "SELECT 
    COUNT(DISTINCT cl.id_cliente) as total_clientes,
    AVG(citas_por_cliente.num_citas) as promedio_citas
FROM cliente cl
LEFT JOIN (
    SELECT id_cliente_cita, COUNT(*) as num_citas
    FROM cita
    WHERE DATE(fechayhora_cita) BETWEEN ? AND ?
    GROUP BY id_cliente_cita
) as citas_por_cliente ON cl.id_cliente = citas_por_cliente.id_cliente_cita";

$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Crear PDF
class MYPDF extends TCPDF {
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(212, 114, 212);
        $this->Cell(0, 15, ' DivinaCita - Informe de Clientes', 0, false, 'C');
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
$pdf->SetTitle('Informe de Clientes');
$pdf->SetMargins(15, 30, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Período
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'Período: ' . $titulo_periodo, 0, 1);
$pdf->Ln(5);

// Estadísticas generales
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'ESTADÍSTICAS GENERALES', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);

$pdf->Cell(90, 8, 'Total de Clientes Activos:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, $stats['total_clientes'] ?? 0, 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Promedio de Citas por Cliente:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, number_format($stats['promedio_citas'] ?? 0, 1), 1, 1, 'R');

$pdf->Ln(10);

// Clientes más frecuentes
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'TOP 20 CLIENTES MÁS FRECUENTES', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->SetFillColor(243, 229, 245);
$pdf->Cell(60, 7, 'Cliente', 1, 0, 'L', true);
$pdf->Cell(30, 7, 'Teléfono', 1, 0, 'C', true);
$pdf->Cell(25, 7, 'Citas', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'Total $', 1, 0, 'C', true);
$pdf->Cell(35, 7, 'Última Cita', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 7);
$fill = false;
foreach ($clientes_frecuentes as $cliente) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
    $pdf->Cell(60, 6, substr($cliente['cliente'], 0, 25), 1, 0, 'L', true);
    $pdf->Cell(30, 6, $cliente['tel_cliente'], 1, 0, 'C', true);
    $pdf->Cell(25, 6, $cliente['total_citas'], 1, 0, 'C', true);
    $pdf->Cell(30, 6, '$' . number_format($cliente['total_gastado'], 0), 1, 0, 'R', true);
    $pdf->Cell(35, 6, date('d/m/Y', strtotime($cliente['ultima_cita'])), 1, 1, 'C', true);
    $fill = !$fill;
}

$pdf->Ln(10);

// Servicios más solicitados
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'SERVICIOS MÁS SOLICITADOS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(243, 229, 245);
$pdf->Cell(130, 8, 'Servicio', 1, 0, 'L', true);
$pdf->Cell(50, 8, 'Veces Solicitado', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($servicios_populares as $servicio) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
    $pdf->Cell(130, 7, $servicio['nombre_servicio'], 1, 0, 'L', true);
    $pdf->Cell(50, 7, $servicio['veces_solicitado'], 1, 1, 'C', true);
    $fill = !$fill;
}

// Pie del documento
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s') . ' (hora Colombia)', 0, 1, 'R');
$pdf->Cell(0, 5, 'Usuario: ' . $_SESSION['usuario']['correo'], 0, 1, 'R');

$pdf->Output('Informe_Clientes_' . date('Y-m-d') . '.pdf', 'I');
?>