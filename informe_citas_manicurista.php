<?php
session_start();
date_default_timezone_set('America/Bogota'); // ✅ Hora Colombia
require_once('TCPDF-main/tcpdf.php');
include("conectar.php");

// Verificar que sea manicurista
if (!isset($_SESSION['usuario']['id']) || $_SESSION['usuario']['rol'] !== 'manicurista') {
    die("Acceso denegado");
}

$user_email = $_SESSION['usuario']['correo'];

// Obtener ID de la manicurista
$stmt = $conn->prepare("SELECT id_manicurista, CONCAT(nombre_manicurista, ' ', apellido_manicurista) as nombre 
                        FROM manicurista m 
                        JOIN usuarios u ON m.id_usuario = u.id_usuario 
                        WHERE u.correo = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$manicurista_data = $result->fetch_assoc();
$stmt->close();

if (!$manicurista_data) {
    die("No se encontró información de manicurista");
}

$id_manicurista = $manicurista_data['id_manicurista'];
$nombre_manicurista = $manicurista_data['nombre'];

// Determinar fechas según período
$periodo = $_GET['periodo'] ?? 'hoy';

switch ($periodo) {
    case 'hoy':
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        $titulo_periodo = 'Hoy - ' . date('d/m/Y');
        break;
    case 'semana':
        $fecha_inicio = date('Y-m-d', strtotime('monday this week'));
        $fecha_fin = date('Y-m-d', strtotime('sunday this week'));
        $titulo_periodo = 'Esta Semana (' . date('d/m', strtotime($fecha_inicio)) . ' - ' . date('d/m', strtotime($fecha_fin)) . ')';
        break;
    case 'mes':
        $fecha_inicio = date('Y-m-01');
        $fecha_fin = date('Y-m-t');
        $meses_es = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $mes_actual = $meses_es[(int)date('m')];
        $titulo_periodo = 'Este Mes - ' . $mes_actual . ' ' . date('Y');
        break;
    default:
        $fecha_inicio = date('Y-m-d');
        $fecha_fin = date('Y-m-d');
        $titulo_periodo = 'Hoy';
}

// Consulta de citas
$sql = "SELECT 
    c.id_cita,
    c.fechayhora_cita,
    c.estado_cita,
    CONCAT(cl.nombre_cliente, ' ', cl.apellido_cliente) as cliente,
    cl.tel_cliente,
    cl.correo_cliente,
    s.nombre_servicio,
    s.precio_servicio,
    s.duracion_minutos,
    COALESCE(d.nombre_diseno, 'Sin diseño') as diseno,
    p.estado_pago
FROM cita c
LEFT JOIN cliente cl ON c.id_cliente_cita = cl.id_cliente
LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
LEFT JOIN diseno d ON dc.id_diseno_detalle = d.id_diseno
LEFT JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE c.id_manicurista_cita = ?
AND DATE(c.fechayhora_cita) BETWEEN ? AND ?
AND c.estado_cita != 'Cancelada'
ORDER BY c.fechayhora_cita ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $id_manicurista, $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();
$citas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Crear PDF
class MYPDF extends TCPDF {
    public $nombre_manicurista;
    public $titulo_periodo;
    
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->SetTextColor(212, 114, 212);
        $this->Cell(0, 10, '💅 DivinaCita', 0, 1, 'C');
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 8, 'Mis Citas - ' . $this->nombre_manicurista, 0, 1, 'C');
        $this->SetFont('helvetica', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 6, $this->titulo_periodo, 0, 1, 'C');
        $this->Ln(5);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C');
    }
}

$pdf = new MYPDF('P', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->nombre_manicurista = $nombre_manicurista;
$pdf->titulo_periodo = $titulo_periodo;

$pdf->SetCreator('DivinaCita');
$pdf->SetAuthor($nombre_manicurista);
$pdf->SetTitle('Mis Citas - ' . $titulo_periodo);

$pdf->SetMargins(15, 40, 15);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Resumen
$total_citas = count($citas);
$citas_pendientes = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Pendiente'));
$citas_confirmadas = count(array_filter($citas, fn($c) => $c['estado_cita'] === 'Confirmada'));

$pdf->SetFillColor(243, 229, 245);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(60, 8, 'Total de Citas: ' . $total_citas, 1, 0, 'L', true);
$pdf->Cell(60, 8, 'Confirmadas: ' . $citas_confirmadas, 1, 0, 'L', true);
$pdf->Cell(60, 8, 'Pendientes: ' . $citas_pendientes, 1, 1, 'L', true);

$pdf->Ln(8);

// Detalle de cada cita
foreach ($citas as $index => $cita) {
    // Verificar si necesita nueva página
    if ($pdf->GetY() > 240) {
        $pdf->AddPage();
    }
    
    // Encabezado de la cita
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 8, 'Cita #' . $cita['id_cita'] . ' - ' . date('d/m/Y H:i', strtotime($cita['fechayhora_cita'])), 1, 1, 'L', true);
    
    // Información de la cita
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    
    $estado_color = [212, 212, 212];
    if ($cita['estado_cita'] === 'Confirmada') $estado_color = [76, 175, 80];
    if ($cita['estado_cita'] === 'Pendiente') $estado_color = [255, 165, 0];
    if ($cita['estado_cita'] === 'En proceso') $estado_color = [33, 150, 243];
    if ($cita['estado_cita'] === 'Completada') $estado_color = [139, 195, 74];
    
    $pdf->SetFillColor(248, 248, 248);
    $pdf->Cell(45, 7, 'Cliente:', 1, 0, 'L', true);
    $pdf->Cell(135, 7, $cita['cliente'], 1, 1, 'L');
    
    $pdf->Cell(45, 7, 'Teléfono:', 1, 0, 'L', true);
    $pdf->Cell(135, 7, $cita['tel_cliente'], 1, 1, 'L');
    
    $pdf->Cell(45, 7, 'Correo:', 1, 0, 'L', true);
    $pdf->Cell(135, 7, $cita['correo_cliente'], 1, 1, 'L');
    
    $pdf->Cell(45, 7, 'Servicio:', 1, 0, 'L', true);
    $pdf->Cell(135, 7, $cita['nombre_servicio'] . ' (' . $cita['duracion_minutos'] . ' min)', 1, 1, 'L');
    
    $pdf->Cell(45, 7, 'Diseño:', 1, 0, 'L', true);
    $pdf->Cell(135, 7, $cita['diseno'], 1, 1, 'L');
    
    $pdf->Cell(45, 7, 'Estado:', 1, 0, 'L', true);
    $pdf->SetFillColor($estado_color[0], $estado_color[1], $estado_color[2]);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->Cell(135, 7, $cita['estado_cita'], 1, 1, 'C', true);
    
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(45, 7, 'Estado Pago:', 1, 0, 'L', true);
    $pdf->SetFillColor(248, 248, 248);
    $pdf->Cell(135, 7, ucfirst($cita['estado_pago']), 1, 1, 'L', true);
    
    $pdf->Ln(5);
}

if ($total_citas === 0) {
    $pdf->SetFont('helvetica', 'I', 12);
    $pdf->SetTextColor(128, 128, 128);
    $pdf->Cell(0, 20, 'No tienes citas programadas para este período', 0, 1, 'C');
}

// Pie del documento
$pdf->Ln(5);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 5, 'Generado el: ' . date('d/m/Y H:i:s'), 0, 1, 'R');

// Salida del PDF
$pdf->Output('Mis_Citas_' . date('Y-m-d') . '.pdf', 'I');
?>