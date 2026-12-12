document.addEventListener('DOMContentLoaded', function() {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').catch(function() {});
    }

    const modalPWA = document.getElementById('modalInstalarPWA');
    const btnInstalar = document.getElementById('btnConfirmarInstalarPWA');
    const btnCerrar = document.getElementById('btnCerrarPWA');
    const boxIOS = document.getElementById('instruccionesIOS');
    const boxBotonFijo = document.getElementById('contenedorBotonFijoPWA');
    const btnFijo = document.getElementById('btnInstalarFijoIndex');

    let eventoInstalacionDiferido = null;

    const yaInstalada = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const pospuestoHasta = parseInt(localStorage.getItem('pwa_pospuesto_hasta') || '0', 10);
    const mostrarAutomatico = !yaInstalada && Date.now() > pospuestoHasta;
    const esIOS = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

    async function ejecutarInstalacionAndroid() {
        if (!eventoInstalacionDiferido) return;
        eventoInstalacionDiferido.prompt();
        const resultado = await eventoInstalacionDiferido.userChoice;
        eventoInstalacionDiferido = null;
        if (modalPWA) modalPWA.style.display = 'none';
        if (resultado.outcome === 'accepted') {
            if (boxBotonFijo) boxBotonFijo.style.display = 'none';
        } else {
            localStorage.setItem('pwa_pospuesto_hasta', String(Date.now() + 3 * 24 * 60 * 60 * 1000));
        }
    }

    window.addEventListener('beforeinstallprompt', function(e) {
        e.preventDefault();
        eventoInstalacionDiferido = e;

        if (!yaInstalada && boxBotonFijo) {
            boxBotonFijo.style.display = 'block';
        }

        if (mostrarAutomatico && modalPWA) {
            if (boxIOS) boxIOS.style.display = 'none';
            if (btnInstalar) btnInstalar.style.display = 'block';
            modalPWA.style.display = 'flex';
        }
    });

    if (btnInstalar) {
        btnInstalar.addEventListener('click', ejecutarInstalacionAndroid);
    }

    if (esIOS && !yaInstalada) {
        if (boxBotonFijo) boxBotonFijo.style.display = 'block';
        if (mostrarAutomatico && modalPWA) {
            setTimeout(function() {
                if (boxIOS) boxIOS.style.display = 'block';
                if (btnInstalar) btnInstalar.style.display = 'none';
                if (btnCerrar) btnCerrar.textContent = 'Entendido';
                modalPWA.style.display = 'flex';
            }, 1500);
        }
    }

    if (btnFijo) {
        btnFijo.addEventListener('click', function() {
            if (eventoInstalacionDiferido) {
                ejecutarInstalacionAndroid();
            } else if (esIOS && modalPWA) {
                if (boxIOS) boxIOS.style.display = 'block';
                if (btnInstalar) btnInstalar.style.display = 'none';
                if (btnCerrar) btnCerrar.textContent = 'Entendido';
                modalPWA.style.display = 'flex';
            }
        });
    }

    if (btnCerrar && modalPWA) {
        btnCerrar.addEventListener('click', function() {
            modalPWA.style.display = 'none';
            localStorage.setItem('pwa_pospuesto_hasta', String(Date.now() + 3 * 24 * 60 * 60 * 1000));
        });
    }
});
