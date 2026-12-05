<?php
session_start();
include("conectar.php");

if (!isset($_SESSION['usuario']['id'])) {
    header("Location: login.php");
    exit;
}

$rol = $_SESSION['usuario']['rol'] ?? '';
$userCorreo = $_SESSION['usuario']['correo'] ?? '';

// Obtener manicuristas para el filtro
$manicuristas = [];
$sql = "SELECT id_manicurista, CONCAT(nombre_manicurista, ' ', apellido_manicurista) as nombre FROM manicurista ORDER BY nombre_manicurista";
if ($res = $conn->query($sql)) {
    $manicuristas = $res->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informes - DivinaCita</title>
    <link rel="icon" href="imagenes/home.ico" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f7f7f7; }
        
        .site-top {
            background: #d472d4;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #000;
        }
        .site-top a { color: #000; text-decoration: none; font-weight: 600; margin-left: 12px; }
        
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        h1 {
            color: #d472d4;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .informes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            align-items: stretch;
        }
        
        .informe-card {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-left: 5px solid #d472d4;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .informe-card form {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .form-content {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .informe-card h3 {
            color: #d472d4;
            margin-bottom: 15px;
            font-size: 18px;
        }
        
        .informe-card p {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
            line-height: 1.6;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #d472d4;
        }
        
        .btn-generar {
            background: #d472d4;
            color: #fff;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
            font-size: 15px;
            margin-top: auto;
        }
        
        .btn-generar:hover {
            background: #b45fb4;
        }
        
        .icon {
            font-size: 30px;
            margin-bottom: 10px;
        }
        
        .spacer {
            flex: 1;
        }
        
        @media (max-width: 768px) {
            .informes-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="site-top">
    <div><strong>DivinaCita - Informes</strong></div>
    <div>
        <span>Sesión: <?= htmlspecialchars($userCorreo) ?></span>
        <a href="principal.php">Inicio</a>
        <a href="logout.php">Cerrar sesión</a>
    </div>
</div>

<div class="container">
    <h1>📊 Informes</h1>
    
    <div class="informes-grid">
        
        <!-- Informe 1: Citas Agendadas -->
        <div class="informe-card">
            <div class="icon">📅</div>
            <h3>1. Informe de Citas Agendadas</h3>
            <p>Listado completo de citas por período, filtrado por estado y manicurista.</p>
            
            <form action="informe_citas.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" value="<?= date('Y-m-01') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Fecha Fin:</label>
                        <input type="date" name="fecha_fin" value="<?= date('Y-m-t') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Estado (opcional):</label>
                        <select name="estado">
                            <option value="">Todos</option>
                            <?php if ($rol === 'cliente'): ?>
                                <option value="Pendiente">Pendiente</option>
                                <option value="Confirmada">Confirmada</option>
                                <option value="En proceso">En proceso</option>
                            <?php else: ?>
                                <option value="Pendiente">Pendiente</option>
                                <option value="Confirmada">Confirmada</option>
                                <option value="En proceso">En proceso</option>
                                <option value="Completada">Completada</option>
                                <option value="Cancelada">Cancelada</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    
                    <?php if ($rol !== 'manicurista' && $rol !== 'cliente'): ?>
                    <div class="form-group">
                        <label>Manicurista (opcional):</label>
                        <select name="manicurista">
                            <option value="">Todas</option>
                            <?php foreach ($manicuristas as $m): ?>
                                <option value="<?= $m['id_manicurista'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        
        <!-- Informe 2: Ingresos (Admin y Manicurista) -->
        <?php if ($rol === 'administrador' || $rol === 'manicurista'): ?>
        <div class="informe-card">
            <div class="icon">💰</div>
            <h3>2. Informe de Ingresos</h3>
            <p><?= $rol === 'manicurista' ? 'Tus ingresos y comisiones generadas.' : 'Total facturado, desglose por servicio y promedio de ingresos.' ?></p>
            
            <form action="informe_ingresos.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" value="<?= date('Y-m-01') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Fecha Fin:</label>
                        <input type="date" name="fecha_fin" value="<?= date('Y-m-t') ?>" required>
                    </div>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Informe 3: Clientes -->
        <?php if ($rol === 'administrador'): ?>
        <div class="informe-card">
            <div class="icon">👥</div>
            <h3>3. Informe de Clientes</h3>
            <p>Clientes más frecuentes y servicios que solicitan.</p>
            
            <form action="informe_clientes.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Período (opcional):</label>
                        <select name="periodo">
                            <option value="mes">Último mes</option>
                            <option value="trimestre">Último trimestre</option>
                            <option value="anio">Último año</option>
                            <option value="todo">Todo el tiempo</option>
                        </select>
                    </div>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Informe 4: Horarios Disponibles -->
        <?php if ($rol === 'administrador'): ?>
        <div class="informe-card">
            <div class="icon">🕐</div>
            <h3>4. Informe de Horarios</h3>
            <p>Días y horas con más citas, franjas horarias menos ocupadas.</p>
            
            <form action="informe_horarios.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Mes:</label>
                        <input type="month" name="mes" value="<?= date('Y-m') ?>" required>
                    </div>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Informe 5: Cancelaciones -->
        <?php if ($rol === 'administrador'): ?>
        <div class="informe-card">
            <div class="icon">❌</div>
            <h3>5. Informe de Cancelaciones</h3>
            <p>Número de cancelaciones, clientes que cancelan frecuentemente.</p>
            
            <form action="informe_cancelaciones.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" value="<?= date('Y-m-01') ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Fecha Fin:</label>
                        <input type="date" name="fecha_fin" value="<?= date('Y-m-t') ?>" required>
                    </div>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Informe 6: Mis Citas (Para Manicuristas) -->
        <?php if ($rol === 'manicurista'): ?>
        <div class="informe-card">
            <div class="icon">📋</div>
            <h3>Mis Citas del Día/Semana</h3>
            <p>Listado de tus citas programadas.</p>
            
            <form action="informe_citas_manicurista.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Período:</label>
                        <select name="periodo" required>
                            <option value="hoy">Hoy</option>
                            <option value="semana">Esta semana</option>
                            <option value="mes">Este mes</option>
                        </select>
                    </div>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar PDF</button>
            </form>
        </div>
        <?php endif; ?>
        
        <!-- Informe 7: Historial del Cliente -->
        <?php if ($rol === 'cliente'): ?>
        <div class="informe-card">
            <div class="icon">📖</div>
            <h3>Mi Historial de Citas</h3>
            <p>Visualiza tus citas completadas y próximas citas programadas.</p>
            
            <form action="informe_historial_cliente.php" method="GET" target="_blank">
                <div class="form-content">
                    <div class="form-group">
                        <label>Fecha Inicio (opcional):</label>
                        <input type="date" name="fecha_inicio" placeholder="Todas las fechas">
                    </div>
                    
                    <div class="form-group">
                        <label>Fecha Fin (opcional):</label>
                        <input type="date" name="fecha_fin" placeholder="Todas las fechas">
                    </div>
                    
                    <p style="color: #999; font-size: 12px; margin: 10px 0;">
                        <em>Deja las fechas vacías para ver todo tu historial</em>
                    </p>
                    
                    <div class="spacer"></div>
                </div>
                
                <button type="submit" class="btn-generar">📄 Generar Mi Historial</button>
            </form>
        </div>
        <?php endif; ?>
        
    </div>
</div>

</body>
</html>