<?php
// licencia_bloqueada.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$mensaje_default = 'Estimado usuario, la licencia de uso de este sistema se encuentra inactiva debido a un pago pendiente o al vencimiento del periodo contratado. Para restablecer el servicio o coordinar la regularización de su cuenta, comuníquese con el proveedor.';
$mensaje_mostrar = !empty($_GET['msj']) ? (string) $_GET['msj'] : $mensaje_default;
$uuid_instalacion = '';
$licencia_vencida = false;

try {
    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/supabase/license_client.php';
    $instalacion = posLicenseInstallationId($conexion);
    $uuid_instalacion = (string) $instalacion['installation_id'];

    // Solo se muestra la opción de renovación si el servicio identifica la licencia como vencida.
    $estadoLicencia = posSupabaseLicenseRpc('pos_license_status', array(
        'p_installation_id' => $uuid_instalacion
    ));
    $licencia_vencida = isset($estadoLicencia['status'])
        && strtolower((string) $estadoLicencia['status']) === 'expired';
} catch (Throwable $e) {
    error_log('[licencia_bloqueada] No se pudo obtener el estado/UUID de licencia: ' . $e->getMessage());
}

$mensaje_mostrar = htmlspecialchars($mensaje_mostrar, ENT_QUOTES, 'UTF-8');
$uuid_mostrar = htmlspecialchars($uuid_instalacion, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Restringido | POS System Pro</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --accent-red: #e11d48; --accent-red-hover: #be123c; --bg-dark: #0f172a; --card-bg: rgba(30, 41, 59, .9); --text-muted: #94a3b8; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Inter, sans-serif; }
        body { background: var(--bg-dark) url('Imagenes/8.jpeg') no-repeat center center; background-size: cover; color: white; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .lock-card { background: var(--card-bg); backdrop-filter: blur(16px); border: 1px solid rgba(255,255,255,.15); padding: 40px 32px; border-radius: 24px; text-align: center; max-width: 480px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,.7); }
        .icon-wrapper { width: 76px; height: 76px; background: rgba(225,29,72,.15); border: 1px solid rgba(225,29,72,.3); border-radius: 50%; display: flex; justify-content: center; align-items: center; margin: 0 auto 20px; color: var(--accent-red); font-size: 2rem; }
        h1 { font-size: 1.6rem; font-weight: 800; margin-bottom: 12px; }
        .message-box { background: rgba(15,23,42,.7); border-left: 4px solid var(--accent-red); padding: 15px 18px; border-radius: 12px; color: #cbd5e1; font-size: .9rem; line-height: 1.5; margin-bottom: 22px; text-align: left; }
        .field-label { text-align: left; font-size: .75rem; color: var(--text-muted); margin: 12px 0 5px; font-weight: 600; }
        .info-server { background: #0f172a; padding: 11px; border-radius: 10px; font-family: monospace; color: #a5b4fc; font-size: .85rem; overflow-wrap: anywhere; border: 1px solid rgba(255,255,255,.08); }
        .uuid-row { display: flex; gap: 8px; margin-bottom: 20px; }
        .uuid-row .info-server { flex: 1; margin: 0; text-align: left; }
        .copy-btn { border: 0; border-radius: 10px; padding: 0 14px; background: #334155; color: white; cursor: pointer; }
        input { width: 100%; padding: 14px; border-radius: 12px; border: 1px solid rgba(255,255,255,.2); background: rgba(15,23,42,.8); color: white; margin-bottom: 15px; text-align: center; font-weight: bold; font-size: .95rem; outline: none; }
        input:focus { border-color: var(--accent-red); }
        .btn-act, .payment-btn { background: var(--accent-red); color: white; border: 0; padding: 14px; width: 100%; border-radius: 12px; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; }
        .btn-act:hover, .payment-btn:hover { background: var(--accent-red-hover); }
        .btn-act:disabled { background: #334155; cursor: not-allowed; }
        .payment-btn { margin: 0 0 18px; background: #15803d; }
        .payment-btn:hover { background: #166534; }
        .renewal-price { margin: 0 0 12px; color: #fde68a; font-weight: 700; font-size: 1.15rem; }
        .contact-dev { margin-top: 20px; font-size: .8rem; color: var(--text-muted); }

        .modal-backdrop { position: fixed; inset: 0; z-index: 1000; display: none; align-items: center; justify-content: center; padding: 18px; background: rgba(2,6,23,.82); }
        .modal-backdrop.is-open { display: flex; }
        .payment-modal { position: relative; width: 100%; max-width: 460px; max-height: 90vh; overflow-y: auto; padding: 28px; border: 1px solid rgba(255,255,255,.15); border-radius: 18px; background: #1e293b; box-shadow: 0 24px 60px rgba(0,0,0,.6); }
        .modal-close { position: absolute; top: 12px; right: 15px; border: 0; background: transparent; color: #cbd5e1; font-size: 1.8rem; cursor: pointer; }
        .payment-modal h2 { margin: 0 30px 18px 0; font-size: 1.35rem; }
        .payment-modal .price { margin-bottom: 17px; padding: 13px; border-radius: 10px; background: #0f172a; color: #fde68a; text-align: center; font-size: 1.5rem; font-weight: 800; }
        .payment-list { list-style: none; margin: 0; padding: 0; }
        .payment-list li { padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,.08); color: #e2e8f0; }
        .payment-list strong { color: #fff; }
        .modal-note { margin: 16px 0; color: #cbd5e1; font-size: .9rem; line-height: 1.5; }
        .modal-uuid-label { margin-bottom: 6px; color: var(--text-muted); font-size: .75rem; font-weight: 700; }
        .modal-uuid { padding: 11px; border-radius: 9px; background: #0f172a; color: #a5b4fc; font-family: monospace; overflow-wrap: anywhere; }
        .modal-copy { width: 100%; margin-top: 10px; padding: 11px; border: 0; border-radius: 9px; background: #334155; color: #fff; font-weight: 700; cursor: pointer; }
        .copy-feedback { min-height: 20px; margin-top: 7px; color: #86efac; font-size: .82rem; }
        @media (max-width: 480px) { .lock-card { padding: 30px 20px; } .payment-modal { padding: 23px 20px; } }
    </style>
</head>
<body>
    <main class="lock-card">
        <div class="icon-wrapper"><i class="fa-solid fa-lock" aria-hidden="true"></i></div>
        <h1>Acceso Restringido</h1>
        <div class="message-box"><?php echo $mensaje_mostrar; ?></div>

        <?php if ($licencia_vencida): ?>
            <div class="renewal-price">Renovación de licencia: US$200</div>
            <button type="button" class="payment-btn" id="openPaymentModal">Ver datos de pago</button>
        <?php endif; ?>

        <div class="field-label">UUID DEL CLIENTE / INSTALACIÓN:</div>
        <div class="uuid-row">
            <div class="info-server" id="uuidInstalacion"><?php echo $uuid_mostrar !== '' ? $uuid_mostrar : 'No disponible; revise la conexión a la base de datos.'; ?></div>
            <?php if ($uuid_instalacion !== ''): ?>
                <button class="copy-btn" type="button" onclick="copiarUuid()" title="Copiar UUID" aria-label="Copiar UUID"><i class="fa-regular fa-copy"></i></button>
            <?php endif; ?>
        </div>

        <form id="formLicencia">
            <input type="text" name="key_cliente" id="key_cliente" placeholder="Pegue la clave de reactivación aquí" required>
            <button type="submit" class="btn-act" id="btnSubmit">Reactivar Sistema</button>
        </form>
        <div class="contact-dev">POS System Pro © <?php echo date('Y'); ?> — Todos los derechos reservados</div>
    </main>

    <?php if ($licencia_vencida): ?>
        <div class="modal-backdrop" id="paymentModal" role="dialog" aria-modal="true" aria-labelledby="paymentModalTitle">
            <section class="payment-modal">
                <button class="modal-close" type="button" id="closePaymentModal" aria-label="Cerrar ventana">&times;</button>
                <h2 id="paymentModalTitle">Datos para renovar la licencia</h2>
                <div class="price">US$200</div>
                <ul class="payment-list">
                    <li><strong>Banco:</strong> Banco de Venezuela (0102)</li>
                    <li><strong>Número de teléfono:</strong> 04129056224</li>
                    <li><strong>Cédula:</strong> 18840477</li>
                </ul>
                <p class="modal-note">Una vez realizado el pago, envía el comprobante y el UUID de esta instalación al proveedor para solicitar la activación. El pago no activa la licencia automáticamente. Confirma el monto equivalente en bolívares antes de pagar.</p>
                <div class="modal-uuid-label">UUID QUE DEBES ENVIAR PARA LA ACTIVACIÓN</div>
                <div class="modal-uuid" id="modalUuid"><?php echo $uuid_mostrar !== '' ? $uuid_mostrar : 'No disponible; revise la conexión a la base de datos.'; ?></div>
                <?php if ($uuid_instalacion !== ''): ?>
                    <button class="modal-copy" type="button" id="copyModalUuid">Copiar UUID</button>
                    <div class="copy-feedback" id="copyFeedback" aria-live="polite"></div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>

    <script>
        function copiarUuid() {
            copiarTexto(document.getElementById('uuidInstalacion').innerText.trim());
        }

        async function copiarTexto(texto) {
            try {
                await navigator.clipboard.writeText(texto);
                if (window.Swal) {
                    Swal.fire({ toast: true, position: 'top', icon: 'success', title: 'UUID copiado', showConfirmButton: false, timer: 1600, background: '#1e293b', color: '#fff' });
                } else {
                    alert('UUID copiado. Envíalo al proveedor para solicitar la activación.');
                }
            } catch (error) {
                const campo = document.createElement('textarea');
                campo.value = texto;
                campo.style.position = 'fixed';
                campo.style.opacity = '0';
                document.body.appendChild(campo);
                campo.select();
                document.execCommand('copy');
                document.body.removeChild(campo);
                const feedback = document.getElementById('copyFeedback');
                if (feedback) feedback.textContent = 'UUID copiado. Envíalo al proveedor para solicitar la activación.';
            }
        }

        const paymentModal = document.getElementById('paymentModal');
        const openPaymentModal = document.getElementById('openPaymentModal');
        const closePaymentModal = document.getElementById('closePaymentModal');
        if (paymentModal && openPaymentModal && closePaymentModal) {
            openPaymentModal.addEventListener('click', () => paymentModal.classList.add('is-open'));
            closePaymentModal.addEventListener('click', () => paymentModal.classList.remove('is-open'));
            paymentModal.addEventListener('click', event => {
                if (event.target === paymentModal) paymentModal.classList.remove('is-open');
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') paymentModal.classList.remove('is-open');
            });
            const copyModalUuid = document.getElementById('copyModalUuid');
            if (copyModalUuid) {
                copyModalUuid.addEventListener('click', async () => {
                    await copiarTexto(document.getElementById('modalUuid').innerText.trim());
                    const feedback = document.getElementById('copyFeedback');
                    if (feedback) feedback.textContent = 'Envía este UUID junto con el comprobante para solicitar la activación.';
                });
            }
        }

        document.getElementById('formLicencia').addEventListener('submit', function(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSubmit');
            const key = document.getElementById('key_cliente').value;
            btn.disabled = true;
            btn.innerText = 'Verificando...';

            fetch('validar_licencia.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'activar_licencia=1&key_cliente=' + encodeURIComponent(key)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({ icon: 'success', title: '¡Sistema Activado!', text: 'La licencia se ha renovado con éxito.', background: '#1e293b', color: '#fff', confirmButtonColor: '#e11d48' })
                        .then(() => { window.location.href = 'index.php'; });
                } else {
                    Swal.fire({ icon: 'error', title: 'Licencia Inválida', text: data.message || 'La clave proporcionada no es válida.', background: '#1e293b', color: '#fff', confirmButtonColor: '#e11d48' });
                    btn.disabled = false;
                    btn.innerText = 'Reactivar Sistema';
                }
            })
            .catch(() => {
                Swal.fire({ icon: 'error', title: 'Error de Red', text: 'No se pudo conectar con el servicio para validar la clave. Comprueba tu conexión a Internet.', background: '#1e293b', color: '#fff', confirmButtonColor: '#e11d48' });
                btn.disabled = false;
                btn.innerText = 'Reactivar Sistema';
            });
        });
    </script>
</body>
</html>
