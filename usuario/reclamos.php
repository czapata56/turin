<?php 
include("template/header.php"); 

$iduser = intval($iduser);

$stmt = $conexion->prepare("SELECT id, asunto, fotografia, estado FROM quejas WHERE iduser = ? ORDER BY id DESC");
$stmt->bind_param("i", $iduser);
$stmt->execute();
$resultado = $stmt->get_result();

$pendientes = [];
$proceso = [];
$finalizadas = [];

while ($row = $resultado->fetch_assoc()) {
    $est = trim($row['estado']);
    if ($est === 'Pendiente') {
        $pendientes[] = $row;
    } elseif ($est === 'Proceso') {
        $proceso[] = $row;
    } elseif ($est === 'Finalizada') {
        $finalizadas[] = $row;
    }
}
$stmt->close();

function renderizarTablaReclamos($lista, $claseBadge, $textoVacio) {
    ?>
    <div class="tabla-scroll">
        <table>
            <thead>
                <tr>
                    <th>Descripción</th>
                    <th>Foto</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($lista) > 0): ?>
                    <?php foreach ($lista as $row): ?>
                        <?php 
                            $foto = trim((string)($row['fotografia'] ?? ''));
                            $tieneFoto = ($foto !== '' && strtolower($foto) !== 'ninguna' && strtolower($foto) !== 'ninguna.jpg');
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['asunto'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <?php if ($tieneFoto): ?>
                                    <img src="../imgup/<?php echo htmlspecialchars($foto, ENT_QUOTES, 'UTF-8'); ?>" class="img-tabla" alt="Evidencia">
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #888;">Sin foto</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="detalle_reclamo.php?id=<?php echo (int)$row['id']; ?>" style="text-decoration: none;">
                                    <span class="badge <?php echo $claseBadge; ?>">
                                        <?php echo htmlspecialchars($row['estado'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="sin-datos"><?php echo $textoVacio; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?> 

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="menu.php">
            <img src="../images/regresar.png" alt="Regresar" />
        </a>
        <img src="../images/reclamos_verde.png" alt="Reclamos" />    
        <h2>Solicitudes y reclamos</h2>
    </section>
            
    <section class="opciones_sub">          
        <a class="opcion_sub" href="nuevo_reclamo.php">
            <img src="../images/mas.png" alt="Nuevo" />Nuevo
        </a>
    </section>

    <div class="bloque-tabla">
        <h4>Pendientes (<?php echo count($pendientes); ?>)</h4>
        <?php renderizarTablaReclamos($pendientes, 'pendiente', 'No hay pendientes.'); ?>
    </div>

    <div class="bloque-tabla">
        <h4>En proceso (<?php echo count($proceso); ?>)</h4>
        <?php renderizarTablaReclamos($proceso, 'proceso', 'No hay en proceso.'); ?>
    </div>

    <div class="bloque-tabla">
        <h4>Finalizadas (<?php echo count($finalizadas); ?>)</h4>
        <?php renderizarTablaReclamos($finalizadas, 'finalizada', 'No hay finalizadas.'); ?>
    </div>
</div>

<?php include("template/footer.php"); ?>
