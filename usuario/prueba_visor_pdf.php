<?php
if (isset($_GET['generar_pdf'])) {
    $objetos = array();
    $objetos[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $objetos[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $objetos[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 595 842] /Contents 5 0 R >>\nendobj\n";
    $objetos[] = "4 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";

    $contenido = "BT\n/F1 20 Tf\n60 760 Td\n(VILLAS TURIN - PRUEBA DE VISOR PDF) Tj\n"
               . "/F1 13 Tf\n0 -35 Td\n(Este PDF se renderiza en Android e iOS dentro del modal.) Tj\n"
               . "0 -25 Td\n(Fecha de prueba: " . date('d/m/Y H:i:s') . ") Tj\nET\n";
    $objetos[] = "5 0 obj\n<< /Length " . strlen($contenido) . " >>\nstream\n" . $contenido . "endstream\nendobj\n";

    $pdf = "%PDF-1.4\n";
    $offsets = array(0);
    foreach ($objetos as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }
    $xrefPos = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objetos); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="prueba_villas_turin.pdf"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba Visor PDF Móvil</title>
    <style>
        body { font-family: sans-serif; background: #f4f1ea; margin: 0; padding: 30px 15px; text-align: center; }
        .btn-probar { background: #5c3d28; color: #fff; border: none; padding: 14px 22px; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.82); z-index: 9999; align-items: center; justify-content: center; padding: 12px; }
        .modal-card { background: #fff; border-radius: 14px; width: 100%; max-width: 720px; max-height: 90vh; display: flex; flex-direction: column; overflow: hidden; }
        .modal-head { background: #5c3d28; color: #fff; padding: 12px 15px; display: flex; justify-content: space-between; align-items: center; }
        .modal-body { padding: 12px; background: #e9e4da; overflow-y: auto; flex: 1; display: flex; flex-direction: column; align-items: center; gap: 12px; min-height: 250px; }
        .btn-top { background: #fff; color: #5c3d28; border: none; padding: 6px 10px; border-radius: 6px; font-weight: bold; font-size: 12px; text-decoration: none; cursor: pointer; }
        .btn-cerrar { background: #dc3545; color: #fff; border: none; width: 28px; height: 28px; border-radius: 50%; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

    <h2>Prueba de Visor PDF en Teléfono</h2>
    <p>Toca el botón para abrir un PDF genérico dentro del modal:</p>
    <button type="button" id="btnAbrirPrueba" data-url="prueba_visor_pdf.php?generar_pdf=1" class="btn-probar">
        📄 Abrir PDF en Modal
    </button>

    <div id="modalPrueba" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-head">
                <strong>Vista Previa PDF</strong>
                <div style="display:flex; gap:8px; align-items:center;">
                    <a id="btnDescargar" href="#" download="prueba.pdf" class="btn-top">⬇️ Guardar</a>
                    <button type="button" id="btnCerrar" class="btn-cerrar">✖</button>
                </div>
            </div>
            <div id="contenedorCanvas" class="modal-body"></div>
        </div>
    </div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="../js/visor_pdf.js"></script>

</body>
</html>


