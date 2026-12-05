<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

if (!isset($_SESSION['usuario']['id'])) {
    die("Acceso denegado");
}

$rol = $_SESSION['usuario']['rol'];
$user_email = $_SESSION['usuario']['correo'];

// Verificar que sea admin o manicurista
if ($rol !== 'administrador' && $rol !== 'manicurista') {
    die("Acceso denegado. Este informe solo está disponible para administradores y manicuristas.");
}

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Si es manicurista, obtener su ID y nombre
$id_manicurista = null;
$nombre_manicurista = null;

if ($rol === 'manicurista') {
    $stmt = $conn->prepare("SELECT id_manicurista, CONCAT(nombre_manicurista, ' ', apellido_manicurista) as nombre 
                            FROM manicurista m 
                            JOIN usuarios u ON m.id_usuario = u.id_usuario 
                            WHERE u.correo = ?");
    $stmt->bind_param("s", $user_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $manicurista_data = $result->fetch_assoc();
    $stmt->close();
    
    if ($manicurista_data) {
        $id_manicurista = $manicurista_data['id_manicurista'];
        $nombre_manicurista = $manicurista_data['nombre'];
    }
}

// Consulta de ingresos totales (usando monto_pago que es el correcto)
$sql_total = "SELECT 
    SUM(p.monto_pago) as total_ingresos,
    COUNT(DISTINCT c.id_cita) as total_citas,
    AVG(p.monto_pago) as promedio_ingreso
FROM pago p
JOIN cita c ON p.id_cita_pago = c.id_cita
WHERE p.estado_pago = 'pagado'
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";

if ($rol === 'manicurista') {
    $sql_total .= " AND c.id_manicurista_cita = ?";
    $stmt = $conn->prepare($sql_total);
    $stmt->bind_param("ssi", $fecha_inicio, $fecha_fin, $id_manicurista);
} else {
    $stmt = $conn->prepare($sql_total);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
}

$stmt->execute();
$totales = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Ingresos por servicio (calculado correctamente)
$sql_servicios = "SELECT 
    s.nombre_servicio,
    s.precio_servicio,
    COUNT(*) as cantidad,
    SUM(s.precio_servicio) as total_servicio
FROM detalle_cita dc
JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
JOIN cita c ON dc.id_cita_detalle = c.id_cita
JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE p.estado_pago = 'pagado'
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";

if ($rol === 'manicurista') {
    $sql_servicios .= " AND c.id_manicurista_cita = ?";
    $sql_servicios .= " GROUP BY s.id_servicio, s.nombre_servicio, s.precio_servicio ORDER BY total_servicio DESC";
    $stmt = $conn->prepare($sql_servicios);
    $stmt->bind_param("ssi", $fecha_inicio, $fecha_fin, $id_manicurista);
} else {
    $sql_servicios .= " GROUP BY s.id_servicio, s.nombre_servicio, s.precio_servicio ORDER BY total_servicio DESC";
    $stmt = $conn->prepare($sql_servicios);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
}

$stmt->execute();
$servicios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Ingresos por diseños (calculado correctamente)
$sql_disenos = "SELECT 
    d.nombre_diseno,
    d.preciadic_diseno,
    COUNT(*) as cantidad,
    SUM(d.preciadic_diseno) as total_disenos
FROM detalle_cita dc
JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
JOIN cita c ON dc.id_cita_detalle = c.id_cita
JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE p.estado_pago = 'pagado'
AND dc.id_diseno_detalle IS NOT NULL
AND d.preciadic_diseno > 0
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";

if ($rol === 'manicurista') {
    $sql_disenos .= " AND c.id_manicurista_cita = ?";
    $sql_disenos .= " GROUP BY d.id_diseno, d.nombre_diseno, d.preciadic_diseno ORDER BY total_disenos DESC";
    $stmt = $conn->prepare($sql_disenos);
    $stmt->bind_param("ssi", $fecha_inicio, $fecha_fin, $id_manicurista);
} else {
    $sql_disenos .= " GROUP BY d.id_diseno, d.nombre_diseno, d.preciadic_diseno ORDER BY total_disenos DESC";
    $stmt = $conn->prepare($sql_disenos);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
}

$stmt->execute();
$disenos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Ingresos por manicurista (SOLO PARA ADMIN)
$manicuristas = [];
if ($rol === 'administrador') {
    $sql_manicuristas = "SELECT 
        CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) as manicurista,
        COUNT(DISTINCT c.id_cita) as num_citas,
        SUM(p.monto_pago) as total_ingreso
    FROM cita c
    JOIN manicurista m ON c.id_manicurista_cita = m.id_manicurista
    JOIN pago p ON c.id_cita = p.id_cita_pago
    WHERE p.estado_pago = 'pagado'
    AND DATE(c.fechayhora_cita) BETWEEN ? AND ?
    GROUP BY m.id_manicurista, manicurista
    ORDER BY total_ingreso DESC";

    $stmt = $conn->prepare($sql_manicuristas);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
    $stmt->execute();
    $manicuristas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Ingresos por día
$sql_diario = "SELECT 
    DATE(c.fechayhora_cita) as fecha,
    COUNT(DISTINCT c.id_cita) as num_citas,
    SUM(p.monto_pago) as ingreso_dia
FROM cita c
JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE p.estado_pago = 'pagado'
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";

if ($rol === 'manicurista') {
    $sql_diario .= " AND c.id_manicurista_cita = ?";
    $sql_diario .= " GROUP BY DATE(c.fechayhora_cita) ORDER BY fecha ASC";
    $stmt = $conn->prepare($sql_diario);
    $stmt->bind_param("ssi", $fecha_inicio, $fecha_fin, $id_manicurista);
} else {
    $sql_diario .= " GROUP BY DATE(c.fechayhora_cita) ORDER BY fecha ASC";
    $stmt = $conn->prepare($sql_diario);
    $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
}

$stmt->execute();
$ingresos_diarios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calcular totales de servicios y diseños
$total_servicios = 0;
foreach ($servicios as $servicio) {
    $total_servicios += $servicio['total_servicio'];
}

$total_disenos = 0;
foreach ($disenos as $diseno) {
    $total_disenos += $diseno['total_disenos'];
}

// CALCULAR TOTAL FACTURADO CORRECTO
$total_facturado = $total_servicios + $total_disenos;

// Calcular comisión del 40% para manicuristas sobre el total facturado real
$comision_manicurista = 0;
$ganancia_negocio = 0;
if ($rol === 'manicurista') {
    $comision_manicurista = $total_facturado * 0.40;
    $ganancia_negocio = $total_facturado * 0.60;
}

// Crear PDF
class MYPDF extends TCPDF {
    public $user_rol;
    public $nombre_manicurista;
    
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(212, 114, 212);
        
        if ($this->user_rol === 'manicurista') {
            $this->Cell(0, 8, ' DivinaCita', 0, 1, 'C');
            $this->SetFont('helvetica', 'B', 13);
            $this->Cell(0, 6, 'Informe de Mis Ingresos', 0, 1, 'C');
            $this->SetFont('helvetica', 'B', 10);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 6, 'Manicurista: ' . $this->nombre_manicurista, 0, 1, 'C');
        } else {
            $this->Cell(0, 10, 'DivinaCita - Informe de Ingresos', 0, 1, 'C');
        }
        $this->Ln(2);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
}

$pdf = new MYPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->user_rol = $rol;
$pdf->nombre_manicurista = $nombre_manicurista;

$pdf->SetCreator('DivinaCita');
$pdf->SetTitle('Informe de Ingresos');
$pdf->SetMargins(15, $rol === 'manicurista' ? 35 : 30, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Período
$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 6, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
$pdf->Ln(3);

// Resumen General
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'RESUMEN GENERAL', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);

// Mostrar desglose para ambos roles
$pdf->Cell(60, 8, 'Total Servicios:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(120, 8, '$' . number_format($total_servicios, 0), 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(243, 229, 245);
$pdf->Cell(60, 8, 'Total Diseños:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(120, 8, '$' . number_format($total_disenos, 0), 1, 1, 'R');

// Total facturado - CON FONDO ROSADO Y VALOR VISIBLE
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(60, 8, 'TOTAL FACTURADO:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(120, 8, '$' . number_format($total_facturado, 0), 1, 1, 'R', true);

// Si es manicurista, mostrar comisión del 40%
if ($rol === 'manicurista') {
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFillColor(144, 238, 144); // Verde claro
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(60, 8, 'TU COMISIÓN (40%):', 1, 0, 'L', true);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(120, 8, '$' . number_format($comision_manicurista, 0), 1, 1, 'R');
    
    $pdf->SetFillColor(243, 229, 245);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(60, 8, 'Negocio (60%):', 1, 0, 'L', true);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(120, 8, '$' . number_format($ganancia_negocio, 0), 1, 1, 'R');
}

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(60, 8, $rol === 'manicurista' ? 'Citas Completadas:' : 'Número de Citas:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(120, 8, $totales['total_citas'] ?? 0, 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(60, 8, 'Promedio por Cita:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$promedio_real = ($totales['total_citas'] > 0) ? ($total_facturado / $totales['total_citas']) : 0;
$pdf->Cell(120, 8, '$' . number_format($promedio_real, 0), 1, 1, 'R');

$pdf->Ln(10);

// Desglose por Servicio
if (count($servicios) > 0) {
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 10, 'DESGLOSE POR SERVICIO', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(243, 229, 245);
    $pdf->Cell(90, 8, 'Servicio', 1, 0, 'L', true);
    $pdf->Cell(40, 8, 'Cantidad', 1, 0, 'C', true);
    $pdf->Cell(50, 8, 'Total', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 9);
    $fill = false;
    foreach ($servicios as $servicio) {
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
        $pdf->Cell(90, 7, substr($servicio['nombre_servicio'], 0, 35), 1, 0, 'L', true);
        $pdf->Cell(40, 7, $servicio['cantidad'], 1, 0, 'C', true);
        $pdf->Cell(50, 7, '$' . number_format($servicio['total_servicio'], 0), 1, 1, 'R', true);
        $fill = !$fill;
    }
    
    $pdf->Ln(10);
}

// Desglose por Diseños
if (count($disenos) > 0) {
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 10, 'DESGLOSE POR DISEÑOS', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(243, 229, 245);
    $pdf->Cell(90, 8, 'Diseño', 1, 0, 'L', true);
    $pdf->Cell(40, 8, 'Cantidad', 1, 0, 'C', true);
    $pdf->Cell(50, 8, 'Total', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 9);
    $fill = false;
    foreach ($disenos as $diseno) {
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
        $pdf->Cell(90, 7, substr($diseno['nombre_diseno'], 0, 35), 1, 0, 'L', true);
        $pdf->Cell(40, 7, $diseno['cantidad'], 1, 0, 'C', true);
        $pdf->Cell(50, 7, '$' . number_format($diseno['total_disenos'], 0), 1, 1, 'R', true);
        $fill = !$fill;
    }
    
    $pdf->Ln(10);
}

// Ingresos por Manicurista (SOLO PARA ADMIN)
if ($rol === 'administrador' && count($manicuristas) > 0) {
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 10, 'INGRESOS POR MANICURISTA', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(243, 229, 245);
    $pdf->Cell(90, 8, 'Manicurista', 1, 0, 'L', true);
    $pdf->Cell(40, 8, 'Citas', 1, 0, 'C', true);
    $pdf->Cell(50, 8, 'Total', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 9);
    $fill = false;
    foreach ($manicuristas as $mani) {
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
        $pdf->Cell(90, 7, $mani['manicurista'], 1, 0, 'L', true);
        $pdf->Cell(40, 7, $mani['num_citas'], 1, 0, 'C', true);
        $pdf->Cell(50, 7, '$' . number_format($mani['total_ingreso'], 0), 1, 1, 'R', true);
        $fill = !$fill;
    }

    $pdf->Ln(10);
}

// Ingresos Diarios
if (count($ingresos_diarios) > 0) {
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 10, 'INGRESOS DIARIOS', 1, 1, 'C', true);

    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(243, 229, 245);
    $pdf->Cell(70, 8, 'Fecha', 1, 0, 'C', true);
    $pdf->Cell(40, 8, 'Citas', 1, 0, 'C', true);
    $pdf->Cell(70, 8, 'Ingreso', 1, 1, 'C', true);

    $pdf->SetFont('helvetica', '', 9);
    $fill = false;
    foreach ($ingresos_diarios as $dia) {
        $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
        $pdf->Cell(70, 7, date('d/m/Y', strtotime($dia['fecha'])), 1, 0, 'C', true);
        $pdf->Cell(40, 7, $dia['num_citas'], 1, 0, 'C', true);
        $pdf->Cell(70, 7, '$' . number_format($dia['ingreso_dia'], 0), 1, 1, 'R', true);
        $fill = !$fill;
    }
}

// Pie del documento
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s') . ' (hora Colombia)', 0, 1, 'R');
$pdf->Cell(0, 5, 'Usuario: ' . $_SESSION['usuario']['correo'], 0, 1, 'R');

$pdf->Output('Informe_Ingresos_' . date('Y-m-d') . '.pdf', 'I');
?>