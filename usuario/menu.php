<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== "ok") {
    header('Location: ../index.php');
    exit;
}

$nombreUsuario = $_SESSION["nombreUsuario"] ?? '';
$iduser        = intval($_SESSION["iduser"] ?? 0);
$imagenuser    = !empty($_SESSION["imagenuser"]) ? $_SESSION["imagenuser"] : 'default.png';
$rol           = $_SESSION["rol"] ?? '';

require_once "../db/db.php";

$saldosPendientes  = 0;
$montoPendienteTot = 0.0;
$chatsSinLeer      = 0;
$encuestasSinVotar = 0;
$ejeCasa           = 0;
$numCasa           = 0;

$stmtU = $conexion->prepare(
    "SELECT u.id_casa, c.eje, c.casa 
     FROM usuarios u 
     LEFT JOIN casas c ON u.id_casa = c.id 
     WHERE u.id = ? LIMIT 1"
);
if ($stmtU) {
    $stmtU->bind_param("i", $iduser);
    $stmtU->execute();
    $rowU = $stmtU->get_result()->fetch_assoc();
    $stmtU->close();

    $idCasa  = intval($rowU['id_casa'] ?? 0);
    $ejeCasa = intval($rowU['eje'] ?? 0);
    $numCasa = intval($rowU['casa'] ?? 0);

    if ($idCasa > 0) {
        $rPagos = @mysqli_query($conexion, "SELECT COUNT(*) AS total, COALESCE(SUM(cantidad), 0) AS suma FROM estados WHERE id_casa = $idCasa AND estado = 'Pendiente'");
        if ($rPagos && $fP = mysqli_fetch_assoc($rPagos)) {
            $saldosPendientes  = (int)$fP['total'];
            $montoPendienteTot = (float)$fP['suma'];
        }

        $rChat = @mysqli_query($conexion, "SELECT COUNT(*) AS total FROM mensajes_chat WHERE id_casa = $idCasa AND rol_emisor = 'admin' AND leido = 0");
        if ($rChat && $fC = mysqli_fetch_assoc($rChat)) {
            $chatsSinLeer = (int)$fC['total'];
        }

        $rEnc = @mysqli_query($conexion, "SELECT COUNT(*) AS total FROM encuestas e WHERE e.estado = 'Activa' AND NOT EXISTS (SELECT 1 FROM encuesta_votos ev WHERE ev.id_encuesta = e.id AND ev.id_casa = $idCasa)");
        if ($rEnc && $fE = mysqli_fetch_assoc($rEnc)) {
            $encuestasSinVotar = (int)$fE['total'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/usuarios.css">
    <title>VILLAS TURIN</title>
    <link rel="icon" href="../images/logo.ico">
    <link rel="manifest" href="../manifest.json">
    <meta name="theme-color" content="#253022">
</head>
<body>

    <header class="header">
        <section class="flex">
            <div id="menu-btn" class="fa-solid fa-bars"></div>

            <a class="logo">
                <img src="../img_user/<?php echo htmlspecialchars($imagenuser, ENT_QUOTES, 'UTF-8'); ?>" alt="Perfil">
            </a>
            <nav class="navbar">
                <a href="perfil.php"><img src="../images/perfil.png" alt="Configuración" />Configuracion</a>
                <?php if (strtolower(trim((string)$rol)) === 'admin'): ?>
                    <a href="../administracion/menu_admin.php"><img src="../images/administracion.png" alt="Administración" />Administracion</a> 
                <?php endif; ?>
                <a href="cerrar.php"><img src="../images/cerrar.png" alt="Cerrar" />Cerrar</a>
            </nav>
        </section>

        <div id="pantalla-carga" class="pantalla-carga-global">
            <div class="spinner-contenedor-global">
                <div class="spinner-global"></div>
                <p id="texto-carga-global">Cargando...</p>
            </div>
        </div>
    </header>

    <div class="contenido">
        <span class="message-count">Hola, <?php echo htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8'); ?></span>
        <section class="imagen_titulo">
            <img src="../images/icono_logo.png" alt="Logo Villas Turín">
        </section>

        <a href="mis_pagos.php" class="tarjeta-resumen-hogar">
            <div class="resumen-propiedad-info">
                <span class="resumen-propiedad-titulo">
                    <?php if ($numCasa > 0): ?>
                        <img src="../images/casa_icono_verde.png" alt="icono" class="imagen_icono">Eje <?php echo $ejeCasa; ?> - Casa <?php echo $numCasa; ?>
                    <?php else: ?>
                        <img src="../images/casa_icono_verde.png" alt="icono" class="imagen_icono">Propiedad por asignar
                    <?php endif; ?>
                </span>
                <span class="resumen-propiedad-sub">
                    <?php echo $saldosPendientes > 0 ? $saldosPendientes . ' cuota(s) pendiente(s) de pago' : 'Estado de cuenta al día'; ?>
                </span>
            </div>

            <?php if ($saldosPendientes > 0): ?>
                <span class="badge-solvencia-deuda">
                    <img src="../images/pendiente_icono_blanco.png" alt="icono" class="imagen_icono">Q.<?php echo number_format($montoPendienteTot, 2); ?>
                </span>
            <?php else: ?>
                <span class="badge-solvencia-ok">
                    <img src="../images/ok_icono_blanco.png" alt="icono" class="imagen_icono">Al día
                </span>
            <?php endif; ?>
        </a>
        
        <section class="opciones">          
            <a class="opcion" href="reclamos.php">
                <img src="../images/reclamos.png" alt="Reclamos" />
                <span class="texto-opcion">Reclamos y solicitudes</span>
            </a>

            <a class="opcion" href="reservas.php">
                <img src="../images/reserva.png" alt="Amenidades" />
                <span class="texto-opcion">Reserva de amenidades</span>
            </a>

            <a class="opcion" href="mis_pagos.php">
                <?php if ($saldosPendientes > 0): ?>
                    <span class="badge-notif-user"><?php echo $saldosPendientes > 99 ? '99+' : $saldosPendientes; ?></span>
                <?php endif; ?>
                <img src="../images/estado.png" alt="Estado de cuenta" />
                <span class="texto-opcion">Estado de cuenta</span>
            </a>

            <a class="opcion" href="informacion.php">
                <img src="../images/informacion.png" alt="Información" />
                <span class="texto-opcion">Informacion</span>
            </a>

            <a class="opcion" href="chat.php">
                <?php if ($chatsSinLeer > 0): ?>
                    <span class="badge-notif-user"><?php echo $chatsSinLeer > 99 ? '99+' : $chatsSinLeer; ?></span>
                <?php endif; ?>
                <img src="../images/chat.png" alt="Chat" />
                <span class="texto-opcion">Chat</span>
            </a>

            <a class="opcion" href="encuestas.php">
                <?php if ($encuestasSinVotar > 0): ?>
                    <span class="badge-notif-user"><?php echo $encuestasSinVotar > 99 ? '99+' : $encuestasSinVotar; ?></span>
                <?php endif; ?>
                <img src="../images/encuesta.png" alt="Encuestas" />
                <span class="texto-opcion">Encuestas</span>
            </a>

            <a class="opcion" href="clasificados.php">
                <img src="../images/clasificados.png" alt="Market" />
                <span class="texto-opcion">Market</span>
            </a>

            <a class="opcion" href="censo_hogar.php">
                <img src="../images/casa.png" alt="Censo del hogar" />
                <span class="texto-opcion">Censo del hogar</span>
            </a>
        </section>
    </div>

    <footer class="footer">
        <div class="credit"><span>Junta directiva</span> | 2026-2027</div>
    </footer>

    <!-- EFECTO NIEVE Y SANTA CLAUS EN ESQUINA INFERIOR DERECHA -->
<div id="capaNieveNavidad" class="capa-nieve-navidad" aria-hidden="true"></div>

<div class="santa-esquina-navidad" aria-hidden="true">
    <span class="santa-figura">🎅</span>
    <span class="santa-gorro-tag">¡Felices Fiestas!</span>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const pantallaCarga = document.getElementById("pantalla-carga");
            const textoCarga = document.getElementById("texto-carga-global");

            if (pantallaCarga) {
                pantallaCarga.classList.add("ocultar-global");
            }

            document.addEventListener("submit", function() {
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Procesando y subiendo... Por favor espera.";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            });

            document.addEventListener("click", function(e) {
                const enlace = e.target.closest("a");
                if (!enlace || !enlace.href) return;
                if (
                    enlace.href.includes("whatsapp.com") ||
                    enlace.href.includes("wa.me") ||
                    enlace.href.startsWith("tel:") ||
                    enlace.href.startsWith("mailto:") ||
                    enlace.href.startsWith("javascript") ||
                    enlace.hash ||
                    enlace.target === "_blank"
                ) {
                    return;
                }
                if (pantallaCarga && textoCarga) {
                    textoCarga.textContent = "Cargando...";
                    pantallaCarga.classList.remove("ocultar-global");
                }
            });

            const contenedorNieve = document.getElementById('capaNieveNavidad');
    if (!contenedorNieve) return;

    const simbolos = ['❄', '❅', '•'];
    const cantidadCopos = 28; // Cantidad ligera para no saturar el teléfono

    for (let i = 0; i < cantidadCopos; i++) {
        const copo = document.createElement('span');
        copo.className = 'copo-nieve';
        copo.textContent = simbolos[i % simbolos.length];

        const left = Math.random() * 100;
        const size = 10 + Math.random() * 11;
        const duration = 5 + Math.random() * 6;
        const delay = Math.random() * -10;
        const opacity = 0.55 + Math.random() * 0.45;

        copo.style.left = left + 'vw';
        copo.style.fontSize = size + 'px';
        copo.style.animationDuration = duration + 's';
        copo.style.animationDelay = delay + 's';
        copo.style.opacity = opacity;

        contenedorNieve.appendChild(copo);
    }
        });
    </script>
    <script src="../js/script.js"></script>

</body>
</html>
