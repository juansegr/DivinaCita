<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

if (!isset($_SESSION['usuario']['id']) || $_SESSION['usuario']['rol'] !== 'administrador') {
    die("Acceso denegado");
}

$mes = $_GET['mes'] ?? date('Y-m');
$fecha_inicio = $mes . '-01';
$fecha_fin = date('Y-m-t', strtotime($fecha_inicio));

// Meses en español
$meses_es = [
    'January' => 'Enero',
    'February' => 'Febrero',
    'March' => 'Marzo',
    'April' => 'Abril',
    'May' => 'Mayo',
    'June' => 'Junio',
    'July' => 'Julio',
    'August' => 'Agosto',
    'September' => 'Septiembre',
    'October' => 'Octubre',
    'November' => 'Noviembre',
    'December' => 'Diciembre'
];

$mes_ingles = date('F', strtotime($fecha_inicio));
$mes_espanol = $meses_es[$mes_ingles];
$anio = date('Y', strtotime($fecha_inicio));

// Citas por día de la semana
$sql_dias = "SELECT 
    DAYNAME(fechayhora_cita) as dia_semana,
    COUNT(*) as num_citas
FROM cita
WHERE DATE(fechayhora_cita) BETWEEN ? AND ?
AND estado_cita != 'Cancelada'
GROUP BY DAYNAME(fechayhora_cita)
ORDER BY FIELD(DAYNAME(fechayhora_cita), 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday')";

$stmt = $conn->prepare($sql_dias);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$citas_por_dia = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Traducir días al español
$dias_es = [
    'Monday' => 'Lunes',
    'Tuesday' => 'Martes',
    'Wednesday' => 'Miércoles',
    'Thursday' => 'Jueves',
    'Friday' => 'Viernes',
    'Saturday' => 'Sábado',
    'Sunday' => 'Domingo'
];

foreach ($citas_por_dia as &$dia) {
    $dia['dia_semana'] = $dias_es[$dia['dia_semana']] ?? $dia['dia_semana'];
}

// Citas por hora del día
$sql_horas = "SELECT 
    HOUR(fechayhora_cita) as hora,
    COUNT(*) as num_citas
FROM cita
WHERE DATE(fechayhora_cita) BETWEEN ? AND ?
AND estado_cita != 'Cancelada'
GROUP BY HOUR(fechayhora_cita)
ORDER BY hora ASC";

$stmt = $conn->prepare($sql_horas);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$citas_por_hora = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Horarios con menos ocupación (franjas libres)
$sql_ocupacion = "SELECT 
    DAYNAME(fechayhora_cita) as dia_semana,
    HOUR(fechayhora_cita) as hora,
    COUNT(*) as ocupacion
FROM cita
WHERE DATE(fechayhora_cita) BETWEEN ? AND ?
AND estado_cita != 'Cancelada'
GROUP BY DAYNAME(fechayhora_cita), HOUR(fechayhora_cita)
ORDER BY ocupacion ASC
LIMIT 10";

$stmt = $conn->prepare($sql_ocupacion);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$franjas_libres = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

foreach ($franjas_libres as &$franja) {
    $franja['dia_semana'] = $dias_es[$franja['dia_semana']] ?? $franja['dia_semana'];
}

// Estadísticas
$total_citas = array_sum(array_column($citas_por_dia, 'num_citas'));
$promedio_dia = $total_citas / max(count($citas_por_dia), 1);

// Crear PDF
class MYPDF extends TCPDF {
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(212, 114, 212);
        $this->Cell(0, 15, ' DivinaCita - Informe de Horarios', 0, false, 'C');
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
$pdf->SetTitle('Informe de Horarios');
$pdf->SetMargins(15, 30, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Período en español
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 8, 'Mes: ' . $mes_espanol . ' ' . $anio, 0, 1);
$pdf->Ln(5);

// Estadísticas generales
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'ESTADÍSTICAS GENERALES', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);

$pdf->Cell(90, 8, 'Total de Citas en el Mes:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, $total_citas, 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Promedio por Día:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, number_format($promedio_dia, 1) . ' citas', 1, 1, 'R');

$pdf->Ln(10);

// Citas por día de la semana
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'DÍAS CON MÁS CITAS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(243, 229, 245);
$pdf->Cell(90, 8, 'Día de la Semana', 1, 0, 'L', true);
$pdf->Cell(90, 8, 'Número de Citas', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($citas_por_dia as $dia) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
    $pdf->Cell(90, 7, $dia['dia_semana'], 1, 0, 'L', true);
    
    // Barra visual
    $porcentaje = ($dia['num_citas'] / max($total_citas, 1)) * 100;
    $pdf->Cell(70, 7, $dia['num_citas'] . ' citas', 1, 0, 'L', true);
    
    $pdf->SetFillColor(212, 114, 212);
    $ancho_barra = ($porcentaje / 100) * 18;
    $pdf->Cell($ancho_barra, 7, '', 1, 0, 'L', true);
    $pdf->Cell(20 - $ancho_barra, 7, '', 1, 1, 'L', false);
    
    $fill = !$fill;
}

$pdf->Ln(10);

// Horas con más citas
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'HORAS CON MÁS CITAS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(243, 229, 245);
$pdf->Cell(90, 8, 'Hora', 1, 0, 'L', true);
$pdf->Cell(90, 8, 'Número de Citas', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($citas_por_hora as $hora) {
    $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
    $hora_formato = sprintf("%02d:00 - %02d:00", $hora['hora'], $hora['hora'] + 1);
    $pdf->Cell(90, 7, $hora_formato, 1, 0, 'L', true);
    $pdf->Cell(90, 7, $hora['num_citas'] . ' citas', 1, 1, 'C', true);
    $fill = !$fill;
}

$pdf->Ln(10);

// Franjas horarias menos ocupadas
$pdf->SetFillColor(139, 195, 74);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'FRANJAS HORARIAS MENOS OCUPADAS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetFillColor(232, 245, 233);
$pdf->Cell(60, 8, 'Día', 1, 0, 'L', true);
$pdf->Cell(60, 8, 'Hora', 1, 0, 'C', true);
$pdf->Cell(60, 8, 'Ocupación', 1, 1, 'C', true);

$pdf->SetFont('helvetica', '', 9);
$fill = false;
foreach ($franjas_libres as $franja) {
    $pdf->SetFillColor($fill ? 240 : 255, $fill ? 250 : 255, $fill ? 240 : 255);
    $hora_formato = sprintf("%02d:00 - %02d:00", $franja['hora'], $franja['hora'] + 1);
    $pdf->Cell(60, 7, $franja['dia_semana'], 1, 0, 'L', true);
    $pdf->Cell(60, 7, $hora_formato, 1, 0, 'C', true);
    $pdf->Cell(60, 7, $franja['ocupacion'] . ' cita(s)', 1, 1, 'C', true);
    $fill = !$fill;
}

$pdf->Ln(5);
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(76, 175, 80);
$pdf->Cell(0, 6, ' Estas franjas son ideales para promocionar y llenar espacios disponibles', 0, 1);

// Pie del documento
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s') . ' (hora Colombia)', 0, 1, 'R');
$pdf->Cell(0, 5, 'Usuario: ' . $_SESSION['usuario']['correo'], 0, 1, 'R');

$pdf->Output('Informe_Horarios_' . date('Y-m-d') . '.pdf', 'I');
?>