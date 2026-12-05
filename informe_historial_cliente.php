<?php
session_start();
date_default_timezone_set('America/Bogota');
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

// Verificar que sea cliente
if (!isset($_SESSION['usuario']['id']) || $_SESSION['usuario']['rol'] !== 'cliente') {
    die("Acceso denegado");
}

$user_email = $_SESSION['usuario']['correo'];

// Obtener filtros de fecha (opcionales)
$fecha_inicio = isset($_GET['fecha_inicio']) && !empty($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : null;
$fecha_fin = isset($_GET['fecha_fin']) && !empty($_GET['fecha_fin']) ? $_GET['fecha_fin'] : null;

// Obtener datos del cliente
$stmt = $conn->prepare("SELECT id_cliente, CONCAT(nombre_cliente, ' ', apellido_cliente) as nombre, 
                        tel_cliente, correo_cliente 
                        FROM cliente c 
                        JOIN usuarios u ON c.id_usuario = u.id_usuario 
                        WHERE u.correo = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$cliente_data = $result->fetch_assoc();
$stmt->close();

if (!$cliente_data) {
    die("No se encontró información del cliente");
}

$id_cliente = $cliente_data['id_cliente'];
$nombre_cliente = $cliente_data['nombre'];

// Construir condiciones de fecha para citas completadas
$where_completadas = "c.id_cliente_cita = ? AND c.estado_cita = 'Completada'";
$params_completadas = [$id_cliente];
$types_completadas = "i";

if ($fecha_inicio && $fecha_fin) {
    $where_completadas .= " AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";
    $params_completadas[] = $fecha_inicio;
    $params_completadas[] = $fecha_fin;
    $types_completadas .= "ss";
} elseif ($fecha_inicio) {
    $where_completadas .= " AND DATE(c.fechayhora_cita) >= ?";
    $params_completadas[] = $fecha_inicio;
    $types_completadas .= "s";
} elseif ($fecha_fin) {
    $where_completadas .= " AND DATE(c.fechayhora_cita) <= ?";
    $params_completadas[] = $fecha_fin;
    $types_completadas .= "s";
}

// Consulta de citas completadas con filtros
$sql_completadas = "SELECT 
    c.id_cita,
    c.fechayhora_cita,
    c.estado_cita,
    CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) as manicurista,
    s.nombre_servicio,
    s.precio_servicio,
    s.duracion_minutos,
    COALESCE(d.nombre_diseno, 'Sin diseño') as diseno,
    p.estado_pago,
    p.monto_pago
FROM cita c
LEFT JOIN manicurista m ON c.id_manicurista_cita = m.id_manicurista
LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
LEFT JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
LEFT JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE $where_completadas
ORDER BY c.fechayhora_cita DESC";

$stmt = $conn->prepare($sql_completadas);
$stmt->bind_param($types_completadas, ...$params_completadas);
$stmt->execute();
$result = $stmt->get_result();
$citas_completadas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Construir condiciones de fecha para próximas citas
$where_proximas = "c.id_cliente_cita = ? 
    AND c.estado_cita IN ('Pendiente', 'Confirmada', 'En proceso')
    AND c.fechayhora_cita >= NOW()";
$params_proximas = [$id_cliente];
$types_proximas = "i";

if ($fecha_inicio && $fecha_fin) {
    $where_proximas .= " AND DATE(c.fechayhora_cita) BETWEEN ? AND ?";
    $params_proximas[] = $fecha_inicio;
    $params_proximas[] = $fecha_fin;
    $types_proximas .= "ss";
} elseif ($fecha_inicio) {
    $where_proximas .= " AND DATE(c.fechayhora_cita) >= ?";
    $params_proximas[] = $fecha_inicio;
    $types_proximas .= "s";
} elseif ($fecha_fin) {
    $where_proximas .= " AND DATE(c.fechayhora_cita) <= ?";
    $params_proximas[] = $fecha_fin;
    $types_proximas .= "s";
}

// Consulta de próximas citas con filtros
$sql_proximas = "SELECT 
    c.id_cita,
    c.fechayhora_cita,
    c.estado_cita,
    CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) as manicurista,
    s.nombre_servicio,
    s.precio_servicio,
    s.duracion_minutos,
    COALESCE(d.nombre_diseno, 'Sin diseño') as diseno,
    p.estado_pago,
    p.monto_pago
FROM cita c
LEFT JOIN manicurista m ON c.id_manicurista_cita = m.id_manicurista
LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
LEFT JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
LEFT JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE $where_proximas
ORDER BY c.fechayhora_cita ASC";

$stmt = $conn->prepare($sql_proximas);
$stmt->bind_param($types_proximas, ...$params_proximas);
$stmt->execute();
$result = $stmt->get_result();
$proximas_citas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calcular totales
$total_invertido = array_sum(array_column($citas_completadas, 'monto_pago'));
$promedio_por_cita = count($citas_completadas) > 0 ? $total_invertido / count($citas_completadas) : 0;

// Crear PDF
class MYPDF extends TCPDF {
    public $nombre_cliente;
    public $periodo_filtro;
    
    public function Header() {
        $this->SetFont('helvetica', 'B', 18);
        $this->SetTextColor(212, 114, 212);
        $this->Cell(0, 10, ' DivinaCita', 0, 1, 'C');
        $this->Ln(3);
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 8, 'Historial de Citas', 0, 1, 'C');
        if (!empty($this->periodo_filtro)) {
            $this->SetFont('helvetica', 'I', 10);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 6, $this->periodo_filtro, 0, 1, 'C');
        }
        $this->Ln(8);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
}

$pdf = new MYPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->nombre_cliente = $nombre_cliente;

// Construir texto del período
if ($fecha_inicio && $fecha_fin) {
    $pdf->periodo_filtro = 'Período: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin));
} elseif ($fecha_inicio) {
    $pdf->periodo_filtro = 'Desde: ' . date('d/m/Y', strtotime($fecha_inicio));
} elseif ($fecha_fin) {
    $pdf->periodo_filtro = 'Hasta: ' . date('d/m/Y', strtotime($fecha_fin));
} else {
    $pdf->periodo_filtro = 'Historial Completo';
}

$pdf->SetCreator('DivinaCita');
$pdf->SetAuthor($nombre_cliente);
$pdf->SetTitle('Mi Historial de Citas');

$pdf->SetMargins(15, 40, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Información del cliente
$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(45, 7, 'Cliente:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(135, 7, $nombre_cliente, 1, 1, 'L');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(45, 7, 'Teléfono:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(135, 7, $cliente_data['tel_cliente'], 1, 1, 'L');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(45, 7, 'Correo:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(135, 7, $cliente_data['correo_cliente'], 1, 1, 'L');

$pdf->Ln(8);

// Resumen
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, 'RESUMEN', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);
$pdf->SetFillColor(248, 248, 248);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Citas Completadas:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, count($citas_completadas), 1, 1, 'R');

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, 'Próximas Citas:', 1, 0, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 8, count($proximas_citas), 1, 1, 'R');

$pdf->Ln(8);

// Próximas Citas
$pdf->SetFillColor(76, 175, 80);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, ' PRÓXIMAS CITAS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);

if (count($proximas_citas) > 0) {
    foreach ($proximas_citas as $cita) {
        if ($pdf->GetY() > 240) {
            $pdf->AddPage();
        }
        
        $pdf->SetFillColor(139, 195, 74);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 8, 'Cita #' . $cita['id_cita'] . ' - ' . date('d/m/Y H:i', strtotime($cita['fechayhora_cita'])), 1, 1, 'L', true);
        
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetFillColor(248, 248, 248);
        
        $pdf->Cell(45, 6, 'Estado:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['estado_cita'], 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Manicurista:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['manicurista'], 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Servicio:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['nombre_servicio'] . ' (' . $cita['duracion_minutos'] . ' min)', 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Diseño:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['diseno'], 1, 1, 'L');
        
        $pdf->Ln(3);
    }
} else {
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor(128, 128, 128);
    $mensaje = ($fecha_inicio || $fecha_fin) ? 'No tienes citas próximas en el período seleccionado' : 'No tienes citas próximas programadas';
    $pdf->Cell(0, 8, $mensaje, 1, 1, 'C');
}

$pdf->Ln(5);

// Citas Completadas
$pdf->SetFillColor(33, 150, 243);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell(0, 10, ' HISTORIAL DE CITAS COMPLETADAS', 1, 1, 'C', true);

$pdf->SetTextColor(0, 0, 0);

if (count($citas_completadas) > 0) {
    foreach ($citas_completadas as $cita) {
        if ($pdf->GetY() > 240) {
            $pdf->AddPage();
        }
        
        $pdf->SetFillColor(212, 114, 212);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 8, 'Cita #' . $cita['id_cita'] . ' - ' . date('d/m/Y H:i', strtotime($cita['fechayhora_cita'])), 1, 1, 'L', true);
        
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetFillColor(248, 248, 248);
        
        $pdf->Cell(45, 6, 'Manicurista:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['manicurista'], 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Servicio:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['nombre_servicio'] . ' - $' . number_format($cita['precio_servicio'], 0), 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Diseño:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['diseno'], 1, 1, 'L');
        
        $pdf->Cell(45, 6, 'Estado de Pago:', 1, 0, 'L', true);
        $pdf->Cell(135, 6, $cita['estado_pago'] ?? 'Pendiente', 1, 1, 'L');
        
        $pdf->Ln(3);
    }
} else {
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor(128, 128, 128);
    $mensaje = ($fecha_inicio || $fecha_fin) ? 'No tienes citas completadas en el período seleccionado' : 'Aún no tienes citas completadas';
    $pdf->Cell(0, 8, $mensaje, 1, 1, 'C');
}

// Pie del documento
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'R');

// Salida del PDF
$filename = 'Mi_Historial_' . date('Y-m-d');
if ($fecha_inicio || $fecha_fin) {
    $filename .= '_filtrado';
}
$pdf->Output($filename . '.pdf', 'I');
?>