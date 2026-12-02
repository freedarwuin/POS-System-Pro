<?php
/**
 * Helpers de presentación y normalización de licencias.
 */

function posLicenseType(array $license): string
{
    $candidates = array('license_type', 'plan_type', 'type', 'kind', 'mode');
    foreach ($candidates as $candidate) {
        if (isset($license[$candidate]) && is_string($license[$candidate])) {
            $value = strtolower(trim($license[$candidate]));
            if (in_array($value, array('demo', 'trial', 'prueba'), true)) {
                return 'demo';
            }
            if (in_array($value, array('vip', 'v.i.p.'), true)) {
                return 'vip';
            }
            if (in_array($value, array('annual', 'anual', 'paid', 'premium'), true)) {
                return 'annual';
            }
        }
    }

    // Compatibilidad mientras Supabase no devuelve type explícitamente.
    // Una licencia activada por clave puede reportar annual_license o activation_key.
    foreach (array('license_category', 'subscription_type', 'plan') as $candidate) {
        if (isset($license[$candidate]) && is_string($license[$candidate])) {
            $value = strtolower(trim($license[$candidate]));
            if (strpos($value, 'vip') !== false) {
                return 'vip';
            }
            if (strpos($value, 'annual') !== false || strpos($value, 'anual') !== false) {
                return 'annual';
            }
            if (strpos($value, 'demo') !== false || strpos($value, 'trial') !== false) {
                return 'demo';
            }
        }
    }

    return (!empty($license['activation_key']) || !empty($license['activated_at']) || !empty($license['annual_license']))
        ? 'annual'
        : 'demo';
}

function posLicenseDisplay(array $license): array
{
    $type = posLicenseType($license);
    $status = isset($license['status']) ? strtolower(trim((string) $license['status'])) : 'expired';
    $expires = isset($license['expires_at']) ? substr((string) $license['expires_at'], 0, 10) : '';

    if ($type === 'vip') {
        $label = 'Licencia VIP';
    } elseif ($type === 'annual') {
        $label = 'Licencia anual';
    } else {
        $label = 'Versión demo';
    }

    $detail = '';
    if ($expires !== '' && $expires !== '1970-01-01') {
        $timestamp = strtotime($expires);
        $detail = $timestamp !== false ? date('d/m/Y', $timestamp) : $expires;
    }

    if ($status === 'active') {
        $label .= ' activa';
    } elseif ($status === 'suspended') {
        $label .= ' suspendida';
    } else {
        $label .= ' vencida';
    }

    return array(
        'type' => $type,
        'status' => $status,
        'label' => $label,
        'detail' => $detail,
    );
}
