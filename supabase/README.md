# Licencias remotas con Supabase

Esta guía documenta la configuración desde cero del servicio remoto de licencias de POS System Pro, incluyendo una instalación local nueva en Windows con AppServ/Apache 2.4 y PHP. El POS conserva MySQL/MariaDB como base operativa; Supabase actúa como servicio de validación y activación de licencias.

El sistema implementa una demo automática de 15 días y licencias anuales de activación única.

## Funcionamiento

- Cada instalación tiene un UUID persistente en `licencia.servidor_id` (MySQL) y `public.pos_installations.installation_id` (Supabase).
- La primera consulta remota registra una demo de 15 días. La demo no se reinicia al vencer.
- Una licencia anual requiere una clave aleatoria de un solo uso, que queda ligada al UUID de la instalación.
- Supabase almacena el hash SHA-256 de las claves; la clave original no se puede recuperar desde la base de datos.
- Una instalación compartida por varias computadoras que usa el mismo servidor y base de datos cuenta como una instalación.

### Flujo de activación de la licencia

```mermaid
flowchart TD
    A[Instalación nueva del POS] --> B{¿Existe servidor_id válido?}
    B -->|No| C[Generar UUID persistente]
    B -->|Sí| D[Usar UUID existente]
    C --> E[Guardar UUID en MySQL]
    D --> E
    E --> F[Llamar pos_license_status UUID]

    F --> G{¿La instalación existe en Supabase?}
    G -->|No| H[Crear registro demo por 15 días]
    G -->|Sí| I[Consultar estado existente]

    H --> J{¿Estado vigente?}
    I --> J
    J -->|Sí| K[POS activo]
    J -->|No| L[POS bloqueado o expirado]

    K --> M{¿Desea activar licencia anual?}
    L --> M
    M -->|No| N[Esperar o renovar antes del vencimiento]
    M -->|Sí| O[Administrador genera clave aleatoria]

    O --> P[Registrar solo hash SHA-256 en Supabase]
    P --> Q[Entregar clave original por canal privado]
    Q --> R[Introducir clave en la pantalla de licencia]
    R --> S[Llamar pos_activate_annual_license UUID, clave]

    S --> T{¿Clave válida y disponible?}
    T -->|No| U[Mostrar clave inválida o ya utilizada]
    T -->|Sí| V{¿Vencimiento actual es superior a hoy?}

    V -->|Sí| W[Extender desde el vencimiento actual + 1 año]
    V -->|No| X[Comenzar 1 año desde hoy]

    W --> Y[Vincular clave al UUID y consumirla]
    X --> Y
    Y --> Z[Licencia anual activa]
    Z --> AA{¿Vence la licencia anual?}
    AA -->|Sí| AB[Licencia expirada]
    AB --> AC[Generar y activar una clave anual nueva]
    AC --> Z
```

## Requisitos

- Proyecto Supabase con acceso a **Project Settings → API** y **SQL Editor**.
- PHP 7.3+ con extensiones `mysqli` y `curl` activas.
- MySQL 5.7+ o MariaDB compatible y Apache.
- Conexión HTTPS saliente desde PHP hacia `https://TU-PROYECTO.supabase.co`.
- Certificados raíz CA configurados para cURL/OpenSSL. En AppServ, esta guía utiliza `C:\AppServ\Apache24\conf\cacert.pem`.

## Instalación nueva completa

Realiza estos pasos para cada instalación desde cero. No reutilices una clave de activación entre instalaciones.
