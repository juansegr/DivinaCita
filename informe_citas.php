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
$user_id = $_SESSION['usuario']['id'];

// Obtener parámetros
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');
$estado = $_GET['estado'] ?? '';
$id_manicurista_filtro = $_GET['manicurista'] ?? '';

// Variables para el encabezado
$nombre_manicurista = null;

// Si es manicurista, obtener su ID y nombre
if ($rol === 'manicurista') {
    $stmt = $conn->prepare("SELECT m.id_manicurista, CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) as nombre 
                           FROM manicurista m 
                           JOIN usuarios u ON m.id_usuario = u.id_usuario 
                           WHERE u.correo = ?");
    $stmt->bind_param("s", $user_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $manicurista_data = $result->fetch_assoc();
    $stmt->close();
    
    if ($manicurista_data) {
        $id_manicurista_filtro = $manicurista_data['id_manicurista'];
        $nombre_manicurista = $manicurista_data['nombre'];
    }
}

// Si es cliente, mostrar TODAS las citas desde hoy (para ver disponibilidad)
if ($rol === 'cliente') {
    $fecha_inicio = date('Y-m-d');
    $fecha_fin = date('Y-m-d', strtotime('+1 year'));
}

// Construir consulta
$sql = "SELECT 
    c.id_cita,
    c.fechayhora_cita,
    c.estado_cita,
    CONCAT(cl.nombre_cliente, ' ', cl.apellido_cliente) as cliente,
    CONCAT(m.nombre_manicurista, ' ', m.apellido_manicurista) as manicurista,
    s.nombre_servicio,
    p.monto_pago,
    p.estado_pago
FROM cita c
LEFT JOIN cliente cl ON c.id_cliente_cita = cl.id_cliente
LEFT JOIN manicurista m ON c.id_manicurista_cita = m.id_manicurista
LEFT JOIN detalle_cita dc ON c.id_cita = dc.id_cita_detalle
LEFT JOIN servicio s ON dc.id_servicio_detalle = s.id_servicio
LEFT JOIN pago p ON c.id_cita = p.id_cita_pago
WHERE DATE(c.fechayhora_cita) BETWEEN ? AND ?";

$params = array($fecha_inicio, $fecha_fin);
$types = "ss";

if (!empty($estado)) {
    $sql .= " AND c.estado_cita = ?";
    $params[] = $estado;
    $types .= "s";
}

if (!empty($id_manicurista_filtro)) {
    $sql .= " AND c.id_manicurista_cita = ?";
    $params[] = $id_manicurista_filtro;
    $types .= "i";
}

$sql .= " ORDER BY c.fechayhora_cita ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$citas = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calcular totales
$total_citas = count($citas);
$completadas = 0;
$canceladas = 0;
foreach ($citas as $c) {
    if ($c['estado_cita'] === 'Completada') $completadas++;
    if ($c['estado_cita'] === 'Cancelada') $canceladas++;
}

$total_ingresos = 0;
foreach ($citas as $c) {
    if ($c['estado_cita'] === 'Completada') {
        $total_ingresos += $c['monto_pago'];
    }
}

// Crear PDF
class MYPDF extends TCPDF {
    private $user_rol;
    private $nombre_manicurista;
    
    public function setUserRol($rol) {
        $this->user_rol = $rol;
    }
    
    public function setNombreManicurista($nombre) {
        $this->nombre_manicurista = $nombre;
    }
    
    public function Header() {
        $this->SetY(15);
        $this->SetFont('helvetica', 'B', 18);
        $this->SetTextColor(212, 114, 212);
        
        // Título según el rol
        if ($this->user_rol === 'cliente') {
            $this->Cell(0, 12, 'DivinaCita - Citas Agendadas (Disponibilidad)', 0, 1, 'C');
        } else {
            $this->Cell(0, 12, 'DivinaCita - Informe de Citas', 0, 1, 'C');
        }
        
        // Si es manicurista, mostrar su nombre
        if ($this->user_rol === 'manicurista' && !empty($this->nombre_manicurista)) {
            $this->SetFont('helvetica', 'B', 11);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 8, 'Manicurista: ' . $this->nombre_manicurista, 0, 1, 'C');
        }
        
        $this->Ln(3);
    }
    
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(128, 128, 128);
        global $user_email;
        $this->Cell(0, 10, 'Generado el: ' . date('d/m/Y H:i:s') . ' (hora Colombia) - Usuario: ' . $user_email, 0, 0, 'L');
        $this->Cell(0, 10, 'Página ' . $this->getAliasNumPage() . ' de ' . $this->getAliasNbPages(), 0, 0, 'R');
    }
}

// Crear PDF en modo HORIZONTAL
$pdf = new MYPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->setUserRol($rol);
if ($rol === 'manicurista') {
    $pdf->setNombreManicurista($nombre_manicurista);
}

$pdf->SetCreator('DivinaCita');
$pdf->SetAuthor('Sistema DivinaCita');
$pdf->SetTitle($rol === 'cliente' ? 'Citas Agendadas - Disponibilidad' : 'Informe de Citas');

$pdf->SetMargins(10, $rol === 'manicurista' ? 40 : 35, 10);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->AddPage();

// Información del período
$pdf->SetFont('helvetica', 'B', 12);
if ($rol === 'cliente') {
    $pdf->Cell(0, 10, 'Citas Agendadas - Desde: ' . date('d/m/Y'), 0, 1, 'C');
    $pdf->SetFont('helvetica', 'I', 10);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 8, '(Todas las citas programadas para verificar disponibilidad)', 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
} else {
    $pdf->Cell(0, 10, 'Periodo: ' . date('d/m/Y', strtotime($fecha_inicio)) . ' - ' . date('d/m/Y', strtotime($fecha_fin)), 0, 1, 'C');
}
$pdf->Ln(5);

// Resumen
$pdf->SetFillColor(212, 114, 212);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 11);

if ($rol === 'cliente') {
    $ancho_total_resumen = 180;
    $margen_izq = ($pdf->getPageWidth() - $ancho_total_resumen) / 2;
    $pdf->SetX($margen_izq);
    
    $ancho_col = $ancho_total_resumen / 2;
    $pendientes = 0;
    foreach ($citas as $c) {
        if ($c['estado_cita'] === 'Pendiente' || $c['estado_cita'] === 'Confirmada' || $c['estado_cita'] === 'En proceso') {
            $pendientes++;
        }
    }
    $pdf->Cell($ancho_col, 10, 'Total de Citas: ' . $total_citas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Citas Ocupadas: ' . $pendientes, 1, 1, 'C', true);
    
} elseif ($rol === 'manicurista') {
    $ancho_total_resumen = 210;
    $margen_izq = ($pdf->getPageWidth() - $ancho_total_resumen) / 2;
    $pdf->SetX($margen_izq);
    
    $ancho_col = $ancho_total_resumen / 3;
    $pdf->Cell($ancho_col, 10, 'Total de Citas: ' . $total_citas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Completadas: ' . $completadas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Canceladas: ' . $canceladas, 1, 1, 'C', true);
    
} else {
    $ancho_total_resumen = 260;
    $margen_izq = ($pdf->getPageWidth() - $ancho_total_resumen) / 2;
    $pdf->SetX($margen_izq);
    
    $ancho_col = $ancho_total_resumen / 4;
    $pdf->Cell($ancho_col, 10, 'Total de Citas: ' . $total_citas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Completadas: ' . $completadas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Canceladas: ' . $canceladas, 1, 0, 'C', true);
    $pdf->Cell($ancho_col, 10, 'Ingresos: $' . number_format($total_ingresos, 0), 1, 1, 'C', true);
}

$pdf->Ln(8);

// Tabla de citas
if ($total_citas > 0) {
    $pdf->SetFillColor(212, 114, 212);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('helvetica', 'B', 9);
    
    // Definir anchos de columnas según el rol
    if ($rol === 'cliente') {
        // Cliente: ID, Fecha/Hora, Manicurista, Servicio, Estado
        $w = array(18, 45, 70, 85, 40);
    } elseif ($rol === 'manicurista') {
        // Manicurista: ID, Fecha/Hora, Cliente, Servicio, Estado, Monto (SIN columna Manicurista)
        $w = array(18, 40, 60, 80, 35, 30);
    } else {
        // Admin: Todas las columnas
        $w = array(18, 35, 50, 50, 60, 30, 27);
    }
    
    $ancho_total_tabla = array_sum($w);
    $margen_izq_tabla = ($pdf->getPageWidth() - $ancho_total_tabla) / 2;
    
    // Encabezado de tabla centrado
    $pdf->SetX($margen_izq_tabla);
    $pdf->Cell($w[0], 9, '#', 1, 0, 'C', true);
    $pdf->Cell($w[1], 9, 'Fecha/Hora', 1, 0, 'C', true);
    
    if ($rol === 'cliente') {
        $pdf->Cell($w[2], 9, 'Manicurista', 1, 0, 'C', true);
        $pdf->Cell($w[3], 9, 'Servicio', 1, 0, 'C', true);
        $pdf->Cell($w[4], 9, 'Estado', 1, 1, 'C', true);
    } elseif ($rol === 'manicurista') {
        // Manicurista: Sin columna de Manicurista
        $pdf->Cell($w[2], 9, 'Cliente', 1, 0, 'C', true);
        $pdf->Cell($w[3], 9, 'Servicio', 1, 0, 'C', true);
        $pdf->Cell($w[4], 9, 'Estado', 1, 0, 'C', true);
        $pdf->Cell($w[5], 9, 'Monto', 1, 1, 'C', true);
    } else {
        // Admin: Todas las columnas
        $pdf->Cell($w[2], 9, 'Cliente', 1, 0, 'C', true);
        $pdf->Cell($w[3], 9, 'Manicurista', 1, 0, 'C', true);
        $pdf->Cell($w[4], 9, 'Servicio', 1, 0, 'C', true);
        $pdf->Cell($w[5], 9, 'Estado', 1, 0, 'C', true);
        $pdf->Cell($w[6], 9, 'Monto', 1, 1, 'C', true);
    }
    
    // Datos
    $pdf->SetTextColor(0, 0, 0);
    $pdf->SetFont('helvetica', '', 8);
    
    $fill = false;
    foreach ($citas as $cita) {
        // Verificar si necesita nueva página
        if ($pdf->GetY() > 175) {
            $pdf->AddPage();
            
            // Re-dibujar encabezado de tabla
            $pdf->SetFillColor(212, 114, 212);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('helvetica', 'B', 9);
            
            $pdf->SetX($margen_izq_tabla);
            $pdf->Cell($w[0], 9, '#', 1, 0, 'C', true);
            $pdf->Cell($w[1], 9, 'Fecha/Hora', 1, 0, 'C', true);
            
            if ($rol === 'cliente') {
                $pdf->Cell($w[2], 9, 'Manicurista', 1, 0, 'C', true);
                $pdf->Cell($w[3], 9, 'Servicio', 1, 0, 'C', true);
                $pdf->Cell($w[4], 9, 'Estado', 1, 1, 'C', true);
            } elseif ($rol === 'manicurista') {
                $pdf->Cell($w[2], 9, 'Cliente', 1, 0, 'C', true);
                $pdf->Cell($w[3], 9, 'Servicio', 1, 0, 'C', true);
                $pdf->Cell($w[4], 9, 'Estado', 1, 0, 'C', true);
                $pdf->Cell($w[5], 9, 'Monto', 1, 1, 'C', true);
            } else {
                $pdf->Cell($w[2], 9, 'Cliente', 1, 0, 'C', true);
                $pdf->Cell($w[3], 9, 'Manicurista', 1, 0, 'C', true);
                $pdf->Cell($w[4], 9, 'Servicio', 1, 0, 'C', true);
                $pdf->Cell($w[5], 9, 'Estado', 1, 0, 'C', true);
                $pdf->Cell($w[6], 9, 'Monto', 1, 1, 'C', true);
            }
            
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('helvetica', '', 8);
        }
        
        // Alternar color de fondo
        $pdf->SetFillColor($fill ? 248 : 255, $fill ? 248 : 255, $fill ? 248 : 255);
        
        // Color según estado
        $estado_bg = array(255, 255, 255);
        if ($cita['estado_cita'] === 'Completada') $estado_bg = array(220, 252, 231);
        if ($cita['estado_cita'] === 'Pendiente') $estado_bg = array(255, 243, 205);
        if ($cita['estado_cita'] === 'Cancelada') $estado_bg = array(254, 226, 226);
        if ($cita['estado_cita'] === 'Confirmada') $estado_bg = array(219, 234, 254);
        if ($cita['estado_cita'] === 'En proceso') $estado_bg = array(187, 222, 251);
        
        // Cada fila centrada
        $pdf->SetX($margen_izq_tabla);
        $pdf->Cell($w[0], 8, $cita['id_cita'], 1, 0, 'C', $fill);
        $pdf->Cell($w[1], 8, date('d/m/Y H:i', strtotime($cita['fechayhora_cita'])), 1, 0, 'C', $fill);
        
        if ($rol === 'cliente') {
            $pdf->Cell($w[2], 8, $cita['manicurista'], 1, 0, 'L', $fill);
            $pdf->Cell($w[3], 8, $cita['nombre_servicio'], 1, 0, 'L', $fill);
            
            $pdf->SetFillColor($estado_bg[0], $estado_bg[1], $estado_bg[2]);
            $pdf->Cell($w[4], 8, $cita['estado_cita'], 1, 1, 'C', true);
            
        } elseif ($rol === 'manicurista') {
            // Manicurista: Cliente, Servicio, Estado, Monto
            $pdf->Cell($w[2], 8, $cita['cliente'], 1, 0, 'L', $fill);
            $pdf->Cell($w[3], 8, $cita['nombre_servicio'], 1, 0, 'L', $fill);
            
            $pdf->SetFillColor($estado_bg[0], $estado_bg[1], $estado_bg[2]);
            $pdf->Cell($w[4], 8, $cita['estado_cita'], 1, 0, 'C', true);
            
            $pdf->SetFillColor($fill ? 248 : 255, $fill ? 248 : 255, $fill ? 248 : 255);
            $pdf->Cell($w[5], 8, '$' . number_format($cita['monto_pago'], 0), 1, 1, 'R', $fill);
            
        } else {
            // Admin: Todas las columnas
            $pdf->Cell($w[2], 8, $cita['cliente'], 1, 0, 'L', $fill);
            $pdf->Cell($w[3], 8, $cita['manicurista'], 1, 0, 'L', $fill);
            $pdf->Cell($w[4], 8, $cita['nombre_servicio'], 1, 0, 'L', $fill);
            
            $pdf->SetFillColor($estado_bg[0], $estado_bg[1], $estado_bg[2]);
            $pdf->Cell($w[5], 8, $cita['estado_cita'], 1, 0, 'C', true);
            
            $pdf->SetFillColor($fill ? 248 : 255, $fill ? 248 : 255, $fill ? 248 : 255);
            $pdf->Cell($w[6], 8, '$' . number_format($cita['monto_pago'], 0), 1, 1, 'R', $fill);
        }
        
        $fill = !$fill;
    }
} else {
    $pdf->SetFont('helvetica', 'I', 12);
    $pdf->SetTextColor(128, 128, 128);
    if ($rol === 'cliente') {
        $pdf->Cell(0, 20, 'No hay citas agendadas próximamente', 0, 1, 'C');
    } else {
        $pdf->Cell(0, 20, 'No hay citas para el periodo seleccionado', 0, 1, 'C');
    }
}

// Salida del PDF
$pdf->Output('Informe_Citas_' . date('Y-m-d') . '.pdf', 'I');
?>