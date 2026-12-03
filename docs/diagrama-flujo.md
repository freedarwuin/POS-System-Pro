# Diagrama de flujo de POS System Pro

Los siguientes diagramas muestran el proceso principal de instalación, acceso y operación del sistema.

## Instalación desde cero

```mermaid
flowchart TD
    A[Inicio] --> B{¿Sistema operativo?}

    B -->|Windows| C[Instalar AppServ]
    B -->|Raspberry Pi/Debian| D[Instalar dependencias o ejecutar instalador.sh]
    B -->|Linux manual| E[Instalar Apache, PHP y MariaDB]

    C --> F[Descargar o clonar el repositorio]
    D --> F
    E --> F

    F --> G{¿Instalación nueva o actualización?}

    G -->|Nueva| H[Crear base puntodeventa]
    G -->|Actualización| I[Crear respaldo completo]

    I --> J[Detener la instalación afectada]
    J --> K[Crear copia de seguridad de archivos]
    K --> L[Crear respaldo de MySQL]
    L --> H

    H --> M[Crear usuario limitado pos_app]
    M --> N[Importar puntodeventa_instalacion.sql]
    N --> O[Configurar conexion.php]

    O --> P[Ejecutar scripts de Supabase]
    P --> Q[Configurar SUPABASE_URL]
    Q --> R[Configurar SUPABASE_PUBLISHABLE_KEY]
    R --> S[Configurar certificado CA para HTTPS]
    S --> T[Configurar POS_BACKUP_DIR]
    T --> U[Configurar permisos de Apache/PHP]

    U --> V[Verificar PHP, MySQL y Apache]
    V --> W{¿La comprobación finalizó correctamente?}

    W -->|No| X[Consultar registros y solución de problemas]
    X --> V

    W -->|Sí| Y[Abrir login.php]
    Y --> Z[Fin de la instalación]
```

## Validación de licencia y acceso

```mermaid
flowchart TD
    A[Usuario abre login.php] --> B[PHP carga validar_licencia.php]
    B --> C[Obtener servidor_id de MySQL]

    C --> D{¿Existe servidor_id válido?}
    D -->|No| E[Generar UUID persistente]
    E --> F[Guardar UUID en licencia.servidor_id]
    D -->|Sí| F

    F --> G[Consultar pos_license_status en Supabase]
    G --> H{¿Existe una instalación?}

    H -->|No| I[Crear licencia demo]
    I --> J[Asignar vigencia de 15 días]
    J --> K[Estado active]

    H -->|Sí| L[Leer licencia existente]

    K --> M[Sincronizar estado con MySQL]
    L --> M

    M --> N{¿Estado devuelto por Supabase?}

    N -->|active| O{¿Tipo de licencia?}
    O -->|demo| P[Permitir acceso mientras esté vigente]
    O -->|annual| P
    O -->|vip| P

    N -->|suspended| Q[Redirigir a licencia_suspendida.php]
    N -->|expired| R[Redirigir a licencia_bloqueada.php]
    N -->|error o sin respuesta| S[Redirigir a licencia_error.php]

    P --> T{¿Credenciales válidas?}
    T -->|Sí| U[Crear sesión de usuario]
    U --> V[Mostrar menú según el rol]
    V --> W[Acceso al POS]

    T -->|No| X[Mostrar error de inicio de sesión]
    X --> A

    Q --> Y[Mostrar UUID y opción de verificación]
    R --> Z[Mostrar UUID y opción de activación]
    S --> AA[Mostrar diagnóstico y opción de reintento]
```

## Activación de licencias

```mermaid
flowchart TD
    A[Administrador solicita UUID al cliente] --> B[Cliente consulta servidor_id en MySQL]
    B --> C[Cliente entrega UUID al administrador]

    C --> D[Administrador genera clave aleatoria]
    D --> E[Convertir clave a mayúsculas y normalizar espacios]
    E --> F[Calcular hash SHA-256]
    F --> G[Guardar solo el hash en pos_license_keys]

    G --> H[Entregar clave original por canal privado]
    H --> I[Cliente ingresa la clave en el POS]

    I --> J[POST validar_licencia.php]
    J --> K[Enviar servidor_id y clave a Supabase]

    K --> L[Ejecutar pos_activate_annual_license]
    L --> M{¿Clave válida y disponible?}

    M -->|No| N[Mostrar clave inválida o ya utilizada]
    N --> I

    M -->|Sí| O[Vincular clave al servidor_id]
    O --> P[Marcar clave como utilizada]
    P --> Q{¿Vigencia existente?}

    Q -->|Activa| R[Extender un año desde el vencimiento existente]
    Q -->|Vencida o demo vencida| S[Activar un año desde hoy]

    R --> T[Actualizar licencia en Supabase]
    S --> T
    T --> U[Sincronizar estado con MySQL]
    U --> V[Habilitar el POS]

    V --> W{¿Licencia VIP o anual requiere contrato?}
    W -->|Sí| X[Mostrar contrato]
    X --> Y{¿Usuario acepta?}
    Y -->|Sí| Z[Registrar aceptación en pos_license_contract_acceptances]
    Y -->|No| AA[Bloquear acceso hasta aceptar]

    W -->|No| AB[Continuar con operación normal]
    Z --> AB
```

## Operación principal del punto de venta

```mermaid
flowchart TD
    A[Usuario inicia sesión] --> B{¿Rol del usuario?}

    B -->|Administrador| C[Acceso completo según permisos]
    B -->|Cajero| D[Acceso POS y permisos asignados]

    C --> E[Panel principal]
    D --> E

    E --> F{¿Operación seleccionada?}

    F -->|Venta| G[Buscar productos]
    G --> H[Agregar productos al carrito]
    H --> I[Calcular impuestos y tasa]
    I --> J[Seleccionar uno o varios métodos de pago]
    J --> K[Registrar venta y detalle]
    K --> L[Actualizar inventario]
    L --> M[Generar ticket o factura]

    F -->|Compra| N[Seleccionar proveedor]
    N --> O[Registrar mercancía recibida]
    O --> P[Actualizar costo e inventario]

    F -->|Crédito| Q[Seleccionar cliente]
    Q --> R[Registrar deuda o abono]

    F -->|Caja| S{¿Turno abierto?}
    S -->|No| T[Abrir turno]
    S -->|Sí| U[Cerrar turno]

    U --> V[Cambiar estado Abierta a Cerrada]
    V --> W{¿Se encontró exactamente un turno?}
    W -->|Sí| X[Crear respaldo SQL automático]
    W -->|No| Y[Evitar respaldo duplicado]

    X --> Z{¿Respaldo creado?}
    Z -->|Sí| AA[Guardar fuera del directorio público]
    Z -->|No| AB[Registrar error sin cancelar el cierre]

    F -->|Inventario| AC[Consultar o ajustar stock]
    F -->|Reportes| AD[Generar resumen o exportar datos]
    F -->|Configuración| AE[Configurar empresa, impuestos y usuarios]

    M --> AF[Retornar al panel]
    P --> AF
    R --> AF
    T --> AF
    AB --> AF
    AA --> AF
    Y --> AF
    AC --> AF
    AD --> AF
    AE --> AF
```

## Actualización del sistema

```mermaid
flowchart TD
    A[Usuario administrador abre Actualizaciones] --> B[Consultar GitHub Releases]
    B --> C{¿GitHub responde?}

    C -->|No| D[Mostrar error de conexión]
    C -->|Sí| E[Obtener releases publicados]

    E --> F[Clasificar como estable o desarrollo]
    F --> G[Comparar versión local con última estable]

    G --> H{¿Tipo de operación?}
    H -->|Actualizar estable| I[Validar CSRF]
    H -->|Instalar estable anterior| J[Validar que sea menor que la instalada]
    H -->|Instalar desarrollo| K[Confirmar advertencia y validar administrador]

    I --> L[Descargar ZIP del release]
    J --> L
    K --> L

    L --> M{¿ZipArchive disponible?}
    M -->|No| N[Mostrar dependencia faltante]
    M -->|Sí| O[Extraer a carpeta temporal]

    O --> P[Validar rutas y tamaño]
    P --> Q{¿El paquete es seguro?}
    Q -->|No| R[Cancelar actualización]
    Q -->|Sí| S[Crear respaldo temporal de archivos existentes]

    S --> T[Reemplazar archivos]
    T --> U[Conservar conexion.php, .htaccess y facturas_adjuntas]
    U --> V{¿Instalación correcta?}

    V -->|Sí| W[Actualizar version.json]
    W --> X[Comprobar el sistema]

    V -->|No| Y[Restaurar respaldo temporal]
    Y --> Z[Conservar versión anterior]

    X --> AA[Fin]
    R --> AA
    N --> AA
    Z --> AA
    D --> AA
```
