<?php 
include("template/header.php"); 

$queryCasas = "SELECT * FROM casas ORDER BY eje ASC, casa ASC";
$resCasas = mysqli_query($conexion, $queryCasas);

$queryEjes = "SELECT DISTINCT eje FROM casas WHERE eje IS NOT NULL ORDER BY eje ASC";
$resEjes = mysqli_query($conexion, $queryEjes);

if (isset($_POST['crear_cobro'])) {
    $tipo_destino = $_POST['tipo_destino'];
    $amount_raw = isset($_POST['amount']) ? $_POST['amount'] : 0;
    $cantidad = floatval($amount_raw);
    $descripcion = mysqli_real_escape_string($conexion, $_POST['descripcion']);
    
    $error_detectado = false;
    $msg_error = "";
    $inserciones_exitosas = 0;

    if ($tipo_destino === 'masivo') {
        $casas_a_cobrar = [];

        if (isset($_POST['masivo_todo'])) {
            $qTodo = mysqli_query($conexion, "SELECT id FROM casas");
            while($r = mysqli_fetch_assoc($qTodo)) { $casas_a_cobrar[] = $r['id']; }
        } elseif (isset($_POST['ejes_seleccionados']) && is_array($_POST['ejes_seleccionados'])) {
            $ejes_limpios = array_map('intval', $_POST['ejes_seleccionados']);
            $string_ejes = implode(',', $ejes_limpios);
            
            $qEjes = mysqli_query($conexion, "SELECT id FROM casas WHERE eje IN ($string_ejes)");
            while($r = mysqli_fetch_assoc($qEjes)) { $casas_a_cobrar[] = $r['id']; }
        }

        if (count($casas_a_cobrar) > 0) {
            foreach ($casas_a_cobrar as $id_casa) {
                $id_casa = intval($id_casa);
                $queryInsert = "INSERT INTO estados (id, id_asunto, cantidad, estado, documento, descripcion, id_casa) 
                                VALUES (NULL, NULL, $cantidad, 'Pendiente', 'ninguno', '$descripcion', $id_casa)";
                if (!mysqli_query($conexion, $queryInsert)) {
                    $error_detectado = true;
                    $msg_error = mysqli_error($conexion);
                    break;
                }
                $inserciones_exitosas++;
            }
        } else {
            $_SESSION['notificacion_error'] = "⚠️ No seleccionaste ningún criterio masivo válido.";
            $error_detectado = true;
        }

        if (!$error_detectado) {
            $_SESSION['notificacion_exito'] = "Cobro masivo generado con éxito para $inserciones_exitosas propiedades.";
            echo "<script>window.location.href='admin_estados.php';</script>";
            exit();
        }

    } else {

        if (isset($_POST['id_casa_individual']) && !empty($_POST['id_casa_individual'])) {
            $id_casa = intval($_POST['id_casa_individual']);
            
            $queryInsert = "INSERT INTO estados (id, id_asunto, cantidad, estado, documento, descripcion, id_casa) 
                            VALUES (NULL, NULL, $cantidad, 'Pendiente', 'ninguno', '$descripcion', $id_casa)";
            
            if (mysqli_query($conexion, $queryInsert)) {
                $_SESSION['notificacion_exito'] = "Cobro individual generado con éxito.";
                echo "<script>window.location.href='admin_estados.php';</script>";
                exit();
            } else {
                $_SESSION['notificacion_error'] = "❌ Error al generar el cobro: " . mysqli_real_escape_string($conexion, mysqli_error($conexion));
            }
        } else {
            $_SESSION['notificacion_error'] = "⚠️ Por favor seleccione una propiedad válida de la lista.";
        }
    }
}
?>
<div class="contenido_sub">

    <section class="titulo">
        <a class="regresar" href="admin_estados.php">
            <img src="../images/regresar_cafe.png" alt="volver" />
        </a>
        <img src="../images/estado_cafe.png" alt="avisos" />    
        <h2>Generar Cobros</h2>
    </section>

    <div class="admin-contenedor">
        <h3>Emitir Nueva Cuota o Cobro</h3>
        
        <div class="selector-tipo">
            <div id="tab-individual" class="opcion-tipo activa" onclick="cambiarMetodo('individual')">Cobro Individual</div>
            <div id="tab-masivo" class="opcion-tipo" onclick="cambiarMetodo('masivo')">Cobro Masivo / Ejes</div>
        </div>

        <form method="POST" id="formCobros" onsubmit="return validarEnvio(event);">
            <input type="hidden" name="tipo_destino" id="tipo_destino" value="individual">

            <div id="panel-individual" class="panel-opcion visible">
                <label class="label-admin">Buscar Propiedad / Casa:</label>
                <div class="contenedor-buscador">
                    <input style="background-color: #e6e3d6;" type="text" id="input-buscador" class="form-control" placeholder="🔍 Escribe el número de casa... (Ej: 45)" autocomplete="off">
                    <input type="hidden" name="id_casa_individual" id="id_casa_individual">
                    <div id="sugerencias-caja" class="lista-busqueda-sugerencias">
                        <?php while($c = mysqli_fetch_assoc($resCasas)): ?>
                            <div class="item-sugerencia" data-id="<?php echo $c['id']; ?>" data-nombre="CASA #<?php echo $c['casa']; ?> (Eje <?php echo $c['eje']; ?>)">
                                🏠 CASA #<?php echo htmlspecialchars($c['casa']); ?> <span style="color:#888; font-size:12px; float:right;">Eje: <?php echo htmlspecialchars($c['eje']); ?></span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <div id="casa-seleccionada-badge" style="margin-top: -10px; margin-bottom: 10px; font-weight: bold; color: #2b3b2c; display: none;"></div>
            </div>
            <!-- ==========================================
               PANEL 2: COBRO MASIVO (CHECKBOXES GENERALES Y EJES)
               ========================================== -->
            <div id="panel-masivo" class="panel-opcion">
                <label class="item-checkbox" style="font-weight: bold; font-size: 10px; margin-bottom: 10px; background: #e6e3d6; padding: 10px; border-radius: 4px;">
                    <input type="checkbox" name="masivo_todo" id="masivo_todo" value="SI" onchange="alternarTodoLasCasas(this)"> 
                    Aplicar a TODAS las casas del condominio
                </label>
                
                <label class="label-admin" id="titulo-ejes" style="margin-bottom: 5px;">O seleccionar por Eje específico:</label>
                <div class="seccion-checkboxes" id="contenedor-ejes">
                    <?php while($ejeRow = mysqli_fetch_assoc($resEjes)): ?>
                        <label class="item-checkbox">
                            <input type="checkbox" name="ejes_seleccionados[]" class="chk-eje" value="<?php echo $ejeRow['eje']; ?>"> 
                            Eje <?php echo htmlspecialchars($ejeRow['eje']); ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <label class="label-admin">Monto / Cantidad (Q.):</label>
            <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>

            <label class="label-admin">Concepto del Cobro:</label>
            <textarea name="descripcion" class="form-control" rows="3" placeholder="Ej: CUOTA DE MANTENIMIENTO CORRESPONDIENTE AL MES" required oninput="this.value = this.value.toUpperCase()"></textarea>

            <button type="submit" name="crear_cobro" class="btn-cobro">
                Emitir Cobro
            </button>
        </form>
    </div>
</div>

<script>
// --- MOTOR QUE CONTROLA LAS CLASES DE TU CONTENEDOR TOAST NATIVO ---
let temporizadorToast = null;

function lanzarToastNativo(mensaje, tipo = 'error') {
    const toast = document.getElementById('contenedor-notificaciones');
    if (!toast) return;

    // Limpiamos estados anteriores y temporizadores activos para evitar encimados
    clearTimeout(temporizadorToast);
    toast.classList.remove('mostrar', 'exito', 'error');

    // Inyectamos el texto del error o éxito directamente al div
    toast.innerText = mensaje;

    // Asignamos la clase del tipo de alerta (.exito o .error)
    toast.classList.add(tipo);
    
    // Agregamos la clase .mostrar con un pequeño delay para asegurar la transición suave
    setTimeout(() => {
        toast.classList.add('mostrar');
    }, 50);

    // Ocultamos la barra animada automáticamente a los 3.5 segundos
    temporizadorToast = setTimeout(() => {
        toast.classList.remove('mostrar');
    }, 3500);
}

// --- VERIFICAR ALERTAS POST-REDIRECCIÓN DESDE EL BACKEND ---
document.addEventListener("DOMContentLoaded", function() {
    <?php if(isset($_SESSION['notificacion_error'])): ?>
        lanzarToastNativo("<?php echo $_SESSION['notificacion_error']; ?>", "error");
        <?php unset($_SESSION['notificacion_error']); ?>
    <?php endif; ?>
});

// --- CONTROL DE PESTAÑAS (TABS) ---
function cambiarMetodo(tipo) {
    document.getElementById('tipo_destino').value = tipo;
    
    if(tipo === 'individual') {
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

// --- INTERFAZ DEL BUSCADOR EN TIEMPO REAL ---
const buscador = document.getElementById('input-buscador');
const sugerenciasCaja = document.getElementById('sugerencias-caja');
const itemsSugeridos = document.querySelectorAll('.item-sugerencia');
const hiddenIdCasa = document.getElementById('id_casa_individual');
const badgeSeleccionado = document.getElementById('casa-seleccionada-badge');

buscador.addEventListener('input', function() {
    const filtro = this.value.toLowerCase().trim();
    if(filtro === "") {
        sugerenciasCaja.style.display = 'none';
        return;
    }
    
    let coincidencias = 0;
    itemsSugeridos.forEach(item => {
        const texto = item.getAttribute('data-nombre').toLowerCase();
        if(texto.includes(filtro)) {
            item.style.display = 'block';
            coincidencias++;
        } else {
            item.style.display = 'none';
        }
    });
    
    sugerenciasCaja.style.display = coincidencias > 0 ? 'block' : 'none';
});

// Asignar evento al hacer clic en un ítem del buscador inteligente
itemsSugeridos.forEach(item => {
    item.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        const nombreCompleto = this.innerText;
        
        hiddenIdCasa.value = id;
        buscador.value = ""; 
        sugerenciasCaja.style.display = 'none';
        
        // Ejecuta tu animación nativa de éxito en tu color de fondo var(--color-tan)
        lanzarToastNativo("📍 Casa asignada correctamente: " + nombreCompleto, "exito");
        
        badgeSeleccionado.innerText = "📍 Seleccionada: " + nombreCompleto;
        badgeSeleccionado.style.display = 'block';
    });
});

document.addEventListener('click', function(e) {
    if (e.target !== buscador) {
        sugerenciasCaja.style.display = 'none';
    }
});

// --- LÓGICA DE CONTROL MASIVO (CHECKBOXES) ---
function alternarTodoLasCasas(chkPrincipal) {
    const checkboxesEjes = document.querySelectorAll('.chk-eje');
    const contenedorEjes = document.getElementById('contenedor-ejes');
    
    checkboxesEjes.forEach(chk => {
        chk.checked = false; 
    });

    if(chkPrincipal.checked) {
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
        if(this.checked) {
            document.getElementById('masivo_todo').checked = false;
            document.getElementById('contenedor-ejes').style.opacity = "1";
            document.getElementById('contenedor-ejes').style.pointerEvents = "auto";
        }
    });
});

// --- VALIDACIONES CONECTADAS DE FORMA DIRECTA A TU CONTENEDOR TOAST NATIVO ---
function validarEnvio(event) {
    const tipo = document.getElementById('tipo_destino').value;
    let mensajeError = "";
    
    if (tipo === 'individual') {
        if (!hiddenIdCasa.value) {
            mensajeError = "❌ Debes buscar y seleccionar una casa de la lista de sugerencias.";
        }
    } else {
        const masivoTodo = document.getElementById('masivo_todo').checked;
        const checksEjes = document.querySelectorAll('.chk-eje:checked').length;
        
        if (!masivoTodo && checksEjes === 0) {
            mensajeError = "❌ Para cobros masivos, debes marcar 'TODAS LAS CASAS' o al menos un 'EJE' específico.";
        }
    }

    if (mensajeError !== "") {
        event.preventDefault(); // Cancela la recarga errónea de la página
        lanzarToastNativo(mensajeError, "error"); // Dispara el toast animado con tus estilos gris/café oscuros
        return false;
    }
    return true;
}
</script>

<?php include("template/footer.php"); ?>
