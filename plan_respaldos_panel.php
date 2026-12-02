<?php
/**
 * El recordatorio de respaldos ya se muestra en configuracion.php.
 * Este punto de inclusión conserva el panel administrativo de licencias
 * junto a la configuración, sin duplicar la tarjeta de respaldo.
 */
require_once __DIR__ . '/supabase/license_display.php';

// El panel para aplicar una licencia solo se muestra durante la versión demo.
if (isset($licenciaActual) && is_array($licenciaActual) && posLicenseType($licenciaActual) === 'demo') {
    require_once __DIR__ . '/licencia_admin_panel.php';
}
