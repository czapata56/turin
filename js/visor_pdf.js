if (window.pdfjsLib) {
    const pdfjsDist = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174';
    pdfjsLib.GlobalWorkerOptions.workerSrc = `${pdfjsDist}/pdf.worker.min.js`;
}

function renderizarDocumentoEnModal(url, contenedor) {
    if (!url || !contenedor) return;

    const rutaLimpia = url.toLowerCase().split('?');
    const esImagen = /\.(jpg|jpeg|png|webp|gif)$/i.test(rutaLimpia);

    if (esImagen) {
        contenedor.innerHTML = '';
        const img = document.createElement('img');
        img.src = url;
        img.alt = 'Documento adjunto';
        img.style.maxWidth = '100%';
        img.style.maxHeight = '75vh';
        img.style.borderRadius = '8px';
        contenedor.appendChild(img);
        return;
    }

    contenedor.innerHTML = '<p style="color:#5c3d28; font-weight:bold;">Cargando PDF oficial...</p>';

    if (!window.pdfjsLib) {
        contenedor.innerHTML = '<p style="color:#c5221f; font-weight:bold;">Error: No se cargó pdf.js.</p>';
        return;
    }

    var loadingTask = pdfjsLib.getDocument({ url: url });
    loadingTask.promise.then(async function(pdf) {
        contenedor.innerHTML = '';
        contenedor.style.flexDirection = 'column';
        contenedor.style.justifyContent = 'flex-start';
        contenedor.style.gap = '10px';

        var outputScale = Math.min(window.devicePixelRatio || 1, 2);
        var anchoDisponible = Math.max(contenedor.clientWidth - 20, 280);

        for (var numPagina = 1; numPagina <= pdf.numPages; numPagina++) {
            var page = await pdf.getPage(numPagina);
            var vpBase = page.getViewport({ scale: 1 });
            var scale = anchoDisponible / vpBase.width;
            var viewport = page.getViewport({ scale: scale });

            var canvas = document.createElement('canvas');
            var context = canvas.getContext('2d');

            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = Math.floor(viewport.width) + "px";
            canvas.style.height = Math.floor(viewport.height) + "px";
            canvas.style.background = "#ffffff";
            canvas.style.borderRadius = "6px";
            canvas.style.boxShadow = "0 2px 8px rgba(0,0,0,0.18)";

            contenedor.appendChild(canvas);

            var transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;
            var renderContext = {
                canvasContext: context,
                transform: transform,
                viewport: viewport
            };

            await page.render(renderContext).promise;
        }
    }).catch(function(err) {
        contenedor.innerHTML = '<p style="color:#c5221f; font-weight:bold;">Error al cargar PDF: ' + err.message + '</p>';
    });
}
