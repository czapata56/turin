<?php 
include("template/header.php"); 

$queryCasas = "SELECT id, casa, eje FROM casas ORDER BY eje ASC, casa ASC";
$resCasas = mysqli_query($conexion, $queryCasas);

$queryEjes = "SELECT DISTINCT eje FROM casas WHERE eje IS NOT NULL ORDER BY eje ASC";
$resEjes = mysqli_query($conexion, $queryEjes);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_cobro'])) {
    $tipo_destino = trim($_POST['tipo_destino'] ?? 'individual');
    $cantidad = floatval($_POST['amount'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($cantidad <= 0 || $descripcion === '') {
        $_SESSION['notificacion_error'] = "El monto debe ser mayor a Q. 0.00 y el concepto es obligatorio.";
    } elseif ($tipo_destino === 'masivo') {
        $casas_a_cobrar = [];

        if (isset($_POST['masivo_todo'])) {
            $qTodo = mysqli_query($conexion, "SELECT id FROM casas");
            while ($r = mysqli_fetch_assoc($qTodo)) {
                $casas_a_cobrar[] = (int)$r['id'];
            }
        } elseif (isset($_POST['ejes_seleccionados']) && is_array($_POST['ejes_seleccionados'])) {
            $ejes_limpios = array_map('intval', $_POST['ejes_seleccionados']);
            if (count($ejes_limpios) > 0) {
                $string_ejes = implode(',', $ejes_limpios);
                $qEjes = mysqli_query($conexion, "SELECT id FROM casas WHERE eje IN ($string_ejes)");
                while ($r = mysqli_fetch_assoc($qEjes)) {
                    $casas_a_cobrar[] = (int)$r['id'];
                }
            }
        }

        if (count($casas_a_cobrar) > 0) {
            mysqli_begin_transaction($conexion);
            try {
                $stmtMasivo = $conexion->prepare(
                    "INSERT INTO estados (id_asunto, cantidad, estado, documento, descripcion, id_casa) 
                     VALUES (NULL, ?, 'Pendiente', 'ninguno', ?, ?)"
                );
                $idCasaParam = 0;
                $stmtMasivo->bind_param("dsi", $cantidad, $descripcion, $idCasaParam);

                $inserciones_exitosas = 0;
                foreach ($casas_a_cobrar as $id_casa) {
                    $idCasaParam = $id_casa;
                    $stmtMasivo->execute();
                    $inserciones_exitosas++;
                }
                $stmtMasivo->close();

                mysqli_commit($conexion);
                $_SESSION['notificacion_exito'] = "Cobro masivo generado con éxito para $inserciones_exitosas propiedades.";
                header("Location: admin_estados.php");
                exit();
            } catch (Exception $e) {
                mysqli_rollback($conexion);
                $_SESSION['notificacion_error'] = "Error al generar el cobro masivo. No se aplicaron cargos.";
            }
        } else {
            $_SESSION['notificacion_error'] = "No seleccionaste ningún criterio masivo válido.";
        }
    } else {
        $id_casa = intval($_POST['id_casa_individual'] ?? 0);
        if ($id_casa > 0) {
            $stmtIndiv = $conexion->prepare(
                "INSERT INTO estados (id_asunto, cantidad, estado, documento, descripcion, id_casa) 
                 VALUES (NULL, ?, 'Pendiente', 'ninguno', ?, ?)"
            );
            $stmtIndiv->bind_param("dsi", $cantidad, $descripcion, $id_casa);

            if ($stmtIndiv->execute()) {
                $stmtIndiv->close();
                $_SESSION['notificacion_exito'] = "Cobro individual generado con éxito.";
                header("Location: admin_estados.php");
                exit();
            } else {
                $stmtIndiv->close();
                $_SESSION['notificacion_error'] = "Error al generar el cobro individual.";
            }
        } else {
            $_SESSION['notificacion_error'] = "Por favor seleccione una propiedad válida de la lista.";
        }
    }
}
?>

<div class="contenido_sub">
    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="Volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="Cobros" />    
        <h2>Generar Cobros</h2>
    </section>

    <div class="admin-contenedor">
        
        <div class="selector-tipo">
            <div id="tab-individual" class="opcion-tipo activa" onclick="cambiarMetodo('individual')">Cobro Individual</div>
            <div id="tab-masivo" class="opcion-tipo" onclick="cambiarMetodo('masivo')">Cobro Masivo / Ejes</div>
        </div>

        <form method="POST" id="formCobros" onsubmit="return validarEnvio(event);">
            <input type="hidden" name="tipo_destino" id="tipo_destino" value="individual">

            <div id="panel-individual" class="panel-opcion visible">
                <label class="label-admin">Buscar Propiedad / Casa:</label>
                <div class="contenedor-buscador">
                    <input style="background-color: var(--color-claro);" type="text" id="input-buscador" class="form-control" placeholder="Escribe el número de casa... (Ej: 45)" autocomplete="off">
                    <input type="hidden" name="id_casa_individual" id="id_casa_individual">
                    <div id="sugerencias-caja" class="lista-busqueda-sugerencias">
                        <?php if ($resCasas): ?>
                            <?php while ($c = mysqli_fetch_assoc($resCasas)): ?>
                                <div class="item-sugerencia" data-id="<?php echo (int)$c['id']; ?>" data-nombre="CASA #<?php echo (int)$c['casa']; ?> (Eje <?php echo (int)$c['eje']; ?>)">
                                    CASA <?php echo (int)$c['casa']; ?> <span style="color:#888; font-size:12px; float:right;">Eje: <?php echo (int)$c['eje']; ?></span>
                                </div>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div id="casa-seleccionada-badge" style="margin-top: -10px; margin-bottom: 10px; font-weight: bold; color: #2b3b2c; display: none;"></div>
            </div>

            <div id="panel-masivo" class="panel-opcion">
                <label class="item-checkbox" style="font-weight: bold; font-size: 12px; margin-bottom: 10px; background: #e6e3d6; padding: 10px; border-radius: 4px;">
                    <input type="checkbox" name="masivo_todo" id="masivo_todo" value="SI" onchange="alternarTodoLasCasas(this)"> 
                    Aplicar a TODAS las casas del condominio
                </label>
                
                <label class="label-admin" id="titulo-ejes" style="margin-bottom: 5px;">O seleccionar por Eje específico:</label>
                <div class="seccion-checkboxes" id="contenedor-ejes">
                    <?php if ($resEjes): ?>
                        <?php while ($ejeRow = mysqli_fetch_assoc($resEjes)): ?>
                            <label class="item-checkbox">
                                <input type="checkbox" name="ejes_seleccionados[]" class="chk-eje" value="<?php echo (int)$ejeRow['eje']; ?>"> 
                                Eje <?php echo (int)$ejeRow['eje']; ?>
                            </label>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="cobros-fin">
                    <label class="label-admin">Monto / Cantidad (Q.):</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" placeholder="0.00" required style="background: var(--color-claro);">

                    <label class="label-admin">Concepto del Cobro:</label>
                    <textarea style="background: var(--color-claro); name="descripcion" class="form-control" rows="3" placeholder="Ej: CUOTA DE MANTENIMIENTO CORRESPONDIENTE AL MES" required oninput="this.value = this.value.toUpperCase()"></textarea>

                    <button type="submit" name="crear_cobro" class="btn-cobro">
                    Emitir Cobro
                    </button>
            </div>

        </form>
    </div>
</div>
<script>
let temporizadorToast = null;

function lanzarToastNativo(mensaje, tipo = 'error') {
    const toast = document.getElementById('contenedor-notificaciones');
    if (!toast || !mensaje) return;

    clearTimeout(temporizadorToast);
    toast.classList.remove('mostrar', 'exito', 'error');
    toast.innerText = mensaje;
    toast.classList.add(tipo);
    
    setTimeout(() => {
        toast.classList.add('mostrar');
    }, 50);

    temporizadorToast = setTimeout(() => {
        toast.classList.remove('mostrar');
    }, 3500);
}

document.addEventListener("DOMContentLoaded", function() {
    <?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (isset($_SESSION['notificacion_error'])): 
        $errMsg = $_SESSION['notificacion_error'];
        unset($_SESSION['notificacion_error']);
    ?>
        lanzarToastNativo(<?php echo json_encode($errMsg); ?>, "error");
    <?php endif; ?>
});

function cambiarMetodo(tipo) {
    document.getElementById('tipo_destino').value = tipo;
    
    if (tipo === 'individual') {
        document.getElementById('tab-individual').classList.add('activa');
        document.getElementById('tab-masivo').classList.remove('activa');
        document.getElementById('panel-individual').classList.add('visible');
        document.getElementById('panel-masivo').classList.remove('visible');
    } else {
        document.getElementById('tab-masivo').classList.add('activa');
        document.getElementById('tab-individual').classList.remove('activa');
        document.getElementById('panel-masivo').classList.add('visible');
        document.getElementById('panel-individual').classList.remove('visible');
    }
}

const buscador = document.getElementById('input-buscador');
const sugerenciasCaja = document.getElementById('sugerencias-caja');
const itemsSugeridos = document.querySelectorAll('.item-sugerencia');
const hiddenIdCasa = document.getElementById('id_casa_individual');
const badgeSeleccionado = document.getElementById('casa-seleccionada-badge');

buscador.addEventListener('input', function() {
    const filtro = this.value.toLowerCase().trim();
    if (filtro === "") {
        sugerenciasCaja.style.display = 'none';
        return;
    }
    
    let coincidencias = 0;
    itemsSugeridos.forEach(item => {
        const texto = item.getAttribute('data-nombre').toLowerCase();
        if (texto.includes(filtro)) {
            item.style.display = 'block';
            coincidencias++;
        } else {
            item.style.display = 'none';
        }
    });
    
    sugerenciasCaja.style.display = coincidencias > 0 ? 'block' : 'none';
});

itemsSugeridos.forEach(item => {
    item.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        const nombreCompleto = this.getAttribute('data-nombre');
        
        hiddenIdCasa.value = id;
        buscador.value = ""; 
        sugerenciasCaja.style.display = 'none';
        
        lanzarToastNativo("📍 Casa asignada: " + nombreCompleto, "exito");
        badgeSeleccionado.innerText = "📍 Seleccionada: " + nombreCompleto;
        badgeSeleccionado.style.display = 'block';
    });
});

document.addEventListener('click', function(e) {
    if (e.target !== buscador) {
        sugerenciasCaja.style.display = 'none';
    }
});

function alternarTodoLasCasas(chkPrincipal) {
    const checkboxesEjes = document.querySelectorAll('.chk-eje');
    const contenedorEjes = document.getElementById('contenedor-ejes');
    
    checkboxesEjes.forEach(chk => {
        chk.checked = false; 
    });

    if (chkPrincipal.checked) {
        contenedorEjes.style.opacity = "0.4";
        contenedorEjes.style.pointerEvents = "none";
        lanzarToastNativo("Modo masivo global activado", "exito");
    } else {
        contenedorEjes.style.opacity = "1";
        contenedorEjes.style.pointerEvents = "auto";
    }
}

document.querySelectorAll('.chk-eje').forEach(chk => {
    chk.addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('masivo_todo').checked = false;
            document.getElementById('contenedor-ejes').style.opacity = "1";
            document.getElementById('contenedor-ejes').style.pointerEvents = "auto";
        }
    });
});

function validarEnvio(event) {
    const tipo = document.getElementById('tipo_destino').value;
    let mensajeError = "";
    
    if (tipo === 'individual') {
        if (!hiddenIdCasa.value) {
            mensajeError = "Debes buscar y seleccionar una casa de la lista de sugerencias.";
        }
    } else {
        const masivoTodo = document.getElementById('masivo_todo').checked;
        const checksEjes = document.querySelectorAll('.chk-eje:checked').length;
        
        if (!masivoTodo && checksEjes === 0) {
            mensajeError = "Para cobros masivos, debes marcar 'TODAS LAS CASAS' o al menos un 'EJE' específico.";
        }
    }

    if (mensajeError !== "") {
        event.preventDefault();
        lanzarToastNativo(mensajeError, "error");
        return false;
    }
    return true;
}
</script>

<?php include("template/footer.php"); ?>
