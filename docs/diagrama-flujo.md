# Diagrama de flujo de POS System Pro

Los siguientes diagramas describen la arquitectura funcional, los procesos principales y las rutas de decisión del sistema.

## Inicio y selección del flujo

```mermaid
flowchart TD
    A[Inicio] --> B{¿El sistema está instalado?}

    B -->|No| C[Seleccionar método de instalación]
    C --> C1[Asistente web en instal o install]
    C --> C2[Instalador automatizado en Debian o Raspberry Pi]
    C --> C3[Instalación manual Windows, Linux o AppServ]

    C1 --> D[Crear base y usuario administrador]
    C2 --> D
    C3 --> D

    D --> E[Importar puntodeventa_instalacion.sql]
    E --> F[Configurar conexion.php]
    F --> G[Ejecutar scripts de Supabase]
    G --> H[Configurar variables, TLS y respaldos]
    H --> I[Comprobación de PHP, MySQL y Apache]

    B -->|Sí| J[Usuario abre login.php]
    I --> J

    J --> K[Validar licencia]
    K --> L{¿Acceso permitido?}
    L -->|No| M[Mostrar pantalla bloqueada, suspendida o de error]
    L -->|Sí| N{¿Credenciales válidas?}
    N -->|No| O[Mostrar error y volver a login]
    N -->|Sí| P[Crear sesión]
    P --> Q[Mostrar menú según rol y permisos]

    O --> J
    M --> J
```

## Instalación y configuración inicial

```mermaid
flowchart TD
    A[Inicio de instalación] --> B{Método de instalación}

    B -->|Asistente web| C[Abrir instal o install]
    C --> D[Comprobar PHP y mysqli]
    D --> E[Solicitar datos de MySQL, base y administrador]

    B -->|Instalador Debian o Raspberry Pi| F[Instalar Apache, PHP, MariaDB y extensiones]
    F --> G[Descargar la rama configurada]
    G --> H[Crear directorio POS-System-Pro]

    B -->|Manual Windows o Linux| I[Instalar Apache, PHP, MySQL o MariaDB]
    I --> J[Clonar o copiar el proyecto]

    E --> K{¿Nueva instalación o actualización?}
    H --> K
    J --> K

    K -->|Nueva| L[Crear base puntodeventa]
    K -->|Actualización| M[Crear respaldo completo de archivos y MySQL]
    M --> N[Detener servicios afectados]
    N --> L

    L --> O[Crear usuario limitado pos_app]
    O --> P[Importar puntodeventa_instalacion.sql]
    P --> Q[Crear tabla licencia y datos iniciales]
    Q --> R[Configurar conexion.php]

    R --> S[Ejecutar scripts Supabase]
    S --> T[Configurar SUPABASE_URL]
    T --> U[Configurar SUPABASE_PUBLISHABLE_KEY]
    U --> V[Configurar CA para HTTPS]
    V --> W[Configurar POS_BACKUP_DIR]
    W --> X[Configurar permisos de Apache y PHP]

    X --> Y[Comprobar mysqli, curl, zip, mbstring y gd]
    Y --> Z{¿La comprobación es correcta?}

    Z -->|No| AA[Registrar diagnóstico y corregir configuración]
    AA --> Y

    Z -->|Sí| AB[Abrir login.php]
    AB --> AC[Fin de la instalación]
```

## Validación de licencia y acceso

```mermaid
flowchart TD
    A[Usuario abre login.php] --> B[Cargar validar_licencia.php]
    B --> C[Obtener servidor_id de MySQL]

    C --> D{¿Existe un UUID válido?}
    D -->|No| E[Generar UUID persistente]
    E --> F[Guardar UUID en licencia.servidor_id]
    D -->|Sí| F

    F --> G{¿Supabase está disponible?}

    G -->|Sí| H[Consultar pos_license_status]
    H --> I{¿Existe la instalación remota?}
    I -->|No| J[Crear licencia demo]
    J --> K[Vigencia de 15 días]
    K --> L[Estado active]
    I -->|Sí| M[Leer tipo, estado y vencimiento]
    L --> N[Sincronizar estado local]
    M --> N

    G -->|No| O[Consultar licencia offline local]
    O --> P{¿Existen datos válidos y vigentes?}
    P -->|Sí| Q[Permitir acceso temporal offline]
    P -->|No| R[Mostrar licencia_error.php]

    N --> S{Estado efectivo}

    S -->|active| T{Tipo de licencia}
    T -->|demo| U[Permitir acceso vigente]
    T -->|annual| U
    T -->|vip| U

    S -->|suspended| V[licencia_suspendida.php]
    S -->|expired| W[licencia_bloqueada.php]
    S -->|error o sin respuesta| R

    U --> X{¿Credenciales válidas?}
    X -->|Sí| Y[Crear sesión de usuario]
    Y --> Z[Aplicar rol y permisos]
    Z --> AA[Mostrar panel principal]

    X -->|No| AB[Mostrar error de inicio de sesión]
    AB --> A

    Q --> X
    V --> AC[Mostrar UUID y opción de verificación]
    W --> AD[Mostrar UUID y opción de activación]
    R --> AE[Mostrar diagnóstico y opción de reintento]
```

## Activación, renovación y contrato de licencia

```mermaid
flowchart TD
    A[Mostrar opción activar licencia] --> B[Cliente obtiene servidor_id]
    B --> C[Entregar UUID al administrador]

    C --> D[Administrador genera clave aleatoria segura]
    D --> E[Normalizar y convertir clave a mayúsculas]
    E --> F[Calcular hash SHA-256]
    F --> G[Registrar solo el hash en pos_license_keys]

    G --> H[Entregar clave original por canal privado]
    H --> I[Cliente ingresa la clave en el POS]
    I --> J[Enviar servidor_id y clave a Supabase]
    J --> K[Ejecutar pos_activate_annual_license]

    K --> L{¿Clave válida y disponible?}
    L -->|No| M[Mostrar clave inválida o ya utilizada]
    M --> I

    L -->|Sí| N[Vincular clave al servidor_id]
    N --> O[Marcar clave como utilizada]
    O --> P{Vigencia existente}

    P -->|Demo o anual vigente| Q[Extender un año desde el vencimiento existente]
    P -->|Vencida o sin vigencia| R[Activar un año desde hoy]

    Q --> S[Actualizar licencia en Supabase]
    R --> S
    S --> T[Sincronizar estado con MySQL]
    T --> U{¿La licencia quedó activa?}

    U -->|No| V[Mostrar error de activación]
    U -->|Sí| W{¿Licencia VIP o anual requiere contrato?}

    W -->|Sí| X[Mostrar versión vigente del contrato]
    X --> Y{¿El usuario acepta?}
    Y -->|Sí| Z[Registrar aceptación y versión]
    Y -->|No| AA[Bloquear acceso hasta aceptar]

    W -->|No| AB[Habilitar operación normal]
    Z --> AB
```

## Operación principal del punto de venta

```mermaid
flowchart TD
    A[Usuario inicia sesión] --> B{Rol del usuario}

    B -->|Admin| C[Acceso completo según permisos]
    B -->|Cajero| D[Acceso POS según permisos]

    C --> E[Panel principal]
    D --> E

    E --> F{Operación seleccionada}

    F -->|Ventas| G[Ventas normales o múltiples]
    G --> H[Seleccionar clientes y productos]
    H --> I[Aplicar precios, impuestos y tasa]
    I --> J[Seleccionar métodos de pago]
    J --> J1[Efectivo, Pago móvil, Punto, Cashea o BioPago]
    J1 --> K[Registrar venta y detalle]
    K --> L[Actualizar inventario]
    L --> M{¿Se requiere factura?}
    M -->|Sí| N[Generar factura o ticket]
    M -->|No| O[Generar ticket]
    N --> P[Guardar adjuntos si existen]
    O --> P

    F -->|Devoluciones| Q[Buscar venta original]
    Q --> R[Validar productos devueltos]
    R --> S[Registrar devolución y restaurar inventario]

    F -->|Compras| T[Seleccionar proveedor]
    T --> U[Registrar mercancía recibida]
    U --> V[Actualizar costos e inventario]

    F -->|Créditos| W[Buscar o crear cliente]
    W --> X[Registrar deuda, abono o pago]

    F -->|Caja| Y{¿Hay turno abierto?}
    Y -->|No| Z[Abrir turno]
    Y -->|Sí| AA[Cerrar turno]

    F -->|Inventario| AB[Consultar stock y movimientos]
    AB --> AC[Agregar, editar o ajustar productos]

    F -->|Proveedores y departamentos| AD[Administrar proveedores y departamentos]

    F -->|Reportes| AE[Ventas, inventario, clientes, cajas y cortes]

    F -->|Configuración| AF[Empresa, impuestos, impresora y tasa]

    F -->|Usuarios| AG[Administrar usuarios y permisos]

    P --> AH[Volver al panel]
    S --> AH
    V --> AH
    X --> AH
    Z --> AH
    AA --> AI[Procesar cierre]
    AI --> AH
    AC --> AH
    AD --> AH
    AE --> AH
    AF --> AH
    AG --> AH
```

## Apertura, cierre de caja y respaldos

```mermaid
flowchart TD
    A[Usuario solicita caja] --> B{¿Existe turno abierto?}

    B -->|No| C[Validar permisos]
    C --> D[Abrir turno]
    D --> E[Registrar usuario, hora y monto inicial]

    B -->|Sí| F[Generar corte o cerrar turno]
    F --> G[Verificar métodos de pago y movimientos]
    G --> H[Confirmar estado final]
    H --> I[Cambiar turno de Abierta a Cerrada]

    I --> J{¿Se encontró exactamente un turno activo?}
    J -->|No| K[Evitar modificación duplicada]
    J -->|Sí| L[Crear respaldo SQL automático]

    L --> M{¿Respaldo creado correctamente?}
    M -->|Sí| N[Guardar fuera del directorio público]
    M -->|No| O[Registrar error sin cancelar el cierre]

    K --> P[Mostrar advertencia]
    N --> Q[Finalizar cierre]
    O --> Q
    P --> Q

    R[Administración solicita respaldo manual] --> S[Validar usuario administrativo]
    S --> T[Generar respaldo SQL]
    T --> U{¿Hay plan programado?}
    U -->|Sí| V[Aplicar frecuencia y retención]
    U -->|No| W[Usar respaldo inmediato]
    V --> X[Guardar en POS_BACKUP_DIR]
    W --> X

    X --> Y[Verificar archivo y registrar resultado]
```

## Inventario, facturación y reportes

```mermaid
flowchart TD
    A[Entrar a administración operativa] --> B{Módulo seleccionado}

    B -->|Inventario| C[Consultar stock]
    C --> D[Crear, editar o desactivar productos]
    D --> E[Registrar movimiento o ajuste]
    E --> F[Actualizar existencias]

    B -->|Facturas| G[Consultar facturas pendientes o emitidas]
    G --> H[Ver detalle]
    H --> I[Registrar pago o adjuntar documento]

    B -->|Créditos| J[Consultar cliente]
    J --> K[Ver historial de deuda y pagos]
    K --> L[Registrar abono o deuda]

    B -->|Historial| M[Consultar ventas y pagos]
    M --> N[Filtrar por fecha, usuario o cliente]

    B -->|Reportes| O[Generar resumen de ventas]
    O --> P[Generar stock o movimientos]
    P --> Q[Generar corte o estadísticas]
    Q --> R{Formato requerido}
    R -->|Pantalla| S[Mostrar reporte]
    R -->|Exportación| T[Exportar o imprimir]

    F --> U[Volver al panel]
    I --> U
    L --> U
    N --> U
    S --> U
    T --> U
```

## Actualización del sistema

```mermaid
flowchart TD
    A[Usuario administrador abre Actualizaciones] --> B[Consultar GitHub Releases]
    B --> C{¿GitHub responde?}

    C -->|No| D[Mostrar error de conexión]
    C -->|Sí| E[Obtener releases publicados]

    E --> F[Clasificar estable y desarrollo]
    F --> G[Comparar versión local con la última estable]

    G --> H{Operación seleccionada}
    H -->|Actualizar estable| I[Validar CSRF]
    H -->|Instalar estable anterior| J[Validar que la versión sea anterior]
    H -->|Instalar desarrollo| K[Mostrar advertencia y validar administrador]

    I --> L[Descargar ZIP]
    J --> L
    K --> L

    L --> M{¿ZipArchive está disponible?}
    M -->|No| N[Mostrar dependencia faltante]
    M -->|Sí| O[Extraer a carpeta temporal]

    O --> P[Validar rutas, archivos y tamaño]
    P --> Q{¿El paquete es seguro?}
    Q -->|No| R[Cancelar actualización]
    Q -->|Sí| S[Crear respaldo temporal]

    S --> T[Reemplazar archivos]
    T --> U[Conservar conexion.php, .htaccess y facturas_adjuntas]
    U --> V{¿Instalación correcta?}

    V -->|Sí| W[Actualizar version.json]
    W --> X[Comprobar PHP, base de datos y licencias]
    X --> Y[Finalizar actualización]

    V -->|No| Z[Restaurar respaldo temporal]
    Z --> AA[Conservar versión anterior]

    R --> AB[Fin]
    N --> AB
    D --> AB
    Y --> AB
    AA --> AB
```

## Administración, seguridad y cierre de sesión

```mermaid
flowchart TD
    A[Usuario autenticado] --> B[Aplicar permisos por módulo]

    B --> C{Acción seleccionada}

    C -->|Perfil| D[Editar datos permitidos]
    D --> E[Actualizar contraseña o perfil]

    C -->|Usuarios| F[Crear, editar o desactivar usuario]
    F --> G[Asignar rol y permisos]

    C -->|Configuración| H[Actualizar empresa, impuestos o impresora]

    C -->|Respaldos| I[Configurar plan o ejecutar respaldo]

    C -->|Limpiar sistema| J[Confirmar acción crítica]
    J --> K[Crear respaldo previo]
    K --> L{¿El usuario confirmó?}
    L -->|No| M[Cancelar operación]
    L -->|Sí| N[Eliminar datos operativos]

    C -->|Logout| O[Invalidar sesión]
    O --> P[Eliminar datos temporales de sesión]

    E --> Q[Volver al panel]
    G --> Q
    H --> Q
    I --> Q
    M --> Q
    N --> Q
    P --> R[Mostrar login.php]

    Q --> S{¿La licencia sigue vigente?}
    S -->|Sí| A
    S -->|No| T[Licencia suspendida, vencida o bloqueada]
```
