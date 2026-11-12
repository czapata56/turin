<?php include("template/header.php"); 

$queryPendientes = "SELECT * FROM quejas WHERE estado = 'Pendiente' and iduser = $iduser ORDER BY id DESC";
$resPendientes = mysqli_query($conexion, $queryPendientes);

$queryProceso = "SELECT * FROM quejas WHERE estado = 'Proceso' and iduser = $iduser ORDER BY id DESC";
$resProceso = mysqli_query($conexion, $queryProceso);

$queryFinalizadas = "SELECT * FROM quejas WHERE estado = 'Finalizada' and iduser = $iduser ORDER BY id DESC";
$resFinalizadas = mysqli_query($conexion, $queryFinalizadas);
?> 

<div class="contenido_sub">
        <section class="titulo">
            <a class="regresar" href="menu.php">
                    <img src="../images/regresar.png" alt="mas" />
            </a>
            <img src="../images/reclamos_verde.png" alt="reclamos" />    
            <h2>solicitudes y reclamos</h2>
        </section>
            
        <section class="opciones_sub">          
            <a class="opcion_sub" href="nuevo_reclamo.php">
                    <img src="../images/mas.png" alt="mas" />Nuevo
            </a>
        </section>

        <div class="bloque-tabla">
            <h4>Pendientes</h4>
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
                        <?php if(mysqli_num_rows($resPendientes) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resPendientes)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['asunto']); ?></td>
                                    <td><img src="../imgup/<?php echo $row['fotografia']; ?>" class="img-tabla" alt="Evidencia"></td>
                                    <td>
                                        <a href="detalle_reclamo.php?id=<?php echo $row['id']; ?>" style="text-decoration: none;">
                                            <span class="badge pendiente"><?php echo $row['estado']; ?></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="sin-datos">No hay pendientes.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bloque-tabla">
            <h4>En proceso</h4>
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
                        <?php if(mysqli_num_rows($resProceso) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resProceso)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['asunto']); ?></td>
                                    <td><img src="../imgup/<?php echo $row['fotografia']; ?>" class="img-tabla" alt="Evidencia"></td>
                                    <td>
                                        <a href="detalle_reclamo.php?id=<?php echo $row['id']; ?>" style="text-decoration: none;">
                                            <span class="badge proceso"><?php echo $row['estado']; ?></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="sin-datos">No hay en proceso.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bloque-tabla">
            <h4>Finalizadas</h4>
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
                        <?php if(mysqli_num_rows($resFinalizadas) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resFinalizadas)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['asunto']); ?></td>
                                    <td><img src="../imgup/<?php echo $row['fotografia']; ?>" class="img-tabla" alt="Evidencia"></td>
                                    <td>
                                        <a href="detalle_reclamo.php?id=<?php echo $row['id']; ?>" style="text-decoration: none;">
                                            <span class="badge finalizada"><?php echo $row['estado']; ?></span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="3" class="sin-datos">No hay finalizadas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    
</div>

<?php include("template/footer.php"); ?>
