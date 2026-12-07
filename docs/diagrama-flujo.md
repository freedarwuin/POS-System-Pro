# Diagrama de flujo de POS System Pro

Diagramas funcionales del sistema: instalación, licencias, operación del POS, caja, administración y actualizaciones.

## Inicio y acceso

```mermaid
flowchart TD
    inicio[Inicio] --> instalado{Sistema instalado}
    instalado -->|No| instalacion[Ejecutar instalador o asistente web]
    instalacion --> configuracion[Configurar base de datos y Supabase]
    configuracion --> login[Abrir login.php]
    instalado -->|Si| login
    login --> licencia[Validar licencia]
    licencia --> acceso{Licencia permite acceso}
    acceso -->|No| pantalla[Mostrar estado de licencia y opciones]
    pantalla --> login
    acceso -->|Si| credenciales{Credenciales validas}
    credenciales -->|No| error[Mostrar error de inicio de sesion]
    error --> login
    credenciales -->|Si| sesion[Crear sesion de usuario]
    sesion --> permisos[Aplicar rol y permisos]
    permisos --> panel[Mostrar panel principal]
```

## Instalación y configuración inicial

```mermaid
flowchart TD
    inicio[Inicio de instalacion] --> metodo{Metodo de instalacion}
    metodo -->|Asistente web| web[Abrir instal o install]
    web --> revisar[Comprobar requisitos de PHP y MySQL]
    revisar --> datos[Solicitar datos de base y administrador]
    metodo -->|Debian o Raspberry Pi| automatica[Ejecutar instalador automatizado]
    automatica --> descargar[Descargar codigo e instalar dependencias]
    metodo -->|Manual| manual[Instalar Apache PHP y MySQL o MariaDB]
    manual --> codigo[Clonar o copiar proyecto]
    datos --> base[Crear base puntodeventa]
    descargar --> base
    codigo --> base
    base --> usuario[Crear usuario limitado pos_app]
    usuario --> esquema[Importar puntodeventa_instalacion.sql]
    esquema --> conexion[Configurar conexion.php]
    conexion --> scripts[Ejecutar scripts SQL de Supabase]
    scripts --> variables[Configurar URL y clave publicable]
    variables --> tls[Configurar certificados TLS]
    tls --> respaldo[Configurar directorio de respaldos]
    respaldo --> validar[Verificar PHP MySQL y Apache]
    validar --> correcto{Comprobacion correcta}
    correcto -->|No| solucionar[Corregir configuracion y revisar registros]
    solucionar --> validar
    correcto -->|Si| login[Abrir login.php]
```

## Validación de licencia y acceso

```mermaid
flowchart TD
    inicio[Abrir login.php] --> uuid[Leer servidor_id local]
    uuid --> valido{UUID valido}
    valido -->|No| crear[Generar UUID persistente]
    crear --> guardar[Guardar UUID en MySQL]
    valido -->|Si| guardar
    guardar --> red{Supabase disponible}
    red -->|Si| consulta[Consultar pos_license_status]
    consulta --> existe{Instalacion registrada}
    existe -->|No| demo[Crear demo de 15 dias]
    existe -->|Si| leer[Leer tipo estado y vencimiento]
    demo --> sync[Sincronizar estado local]
    leer --> sync
    red -->|No| offline[Consultar licencia offline local]
    offline --> offlinevalida{Licencia offline valida y vigente}
    offlinevalida -->|Si| credenciales{Credenciales validas}
    offlinevalida -->|No| error[Mostrar licencia_error.php]
    sync --> estado{Estado de licencia}
    estado -->|active| vigente{Tipo demo annual o vip vigente}
    vigente -->|Si| credenciales
    estado -->|suspended| suspendida[Mostrar licencia_suspendida.php]
    estado -->|expired| vencida[Mostrar licencia_bloqueada.php]
    estado -->|error| error
    credenciales -->|No| login[Mostrar error y volver al login]
    credenciales -->|Si| sesion[Crear sesion y aplicar permisos]
    suspendida --> verificar[Permitir verificar estado]
    vencida --> activar[Permitir activar licencia]
    error --> reintentar[Mostrar diagnostico y reintentar]
```

## Activación y contrato de licencia

```mermaid
flowchart TD
    uuid[Obtener UUID del cliente] --> generar[Generar clave aleatoria segura]
    generar --> hash[Calcular hash SHA-256 normalizado]
    hash --> registrar[Guardar solo el hash en pos_license_keys]
    registrar --> entregar[Entregar clave original por canal privado]
    entregar --> ingresar[Ingresar clave en el POS]
    ingresar --> rpc[Llamar pos_activate_annual_license]
    rpc --> valida{Clave valida y disponible}
    valida -->|No| error[Informar clave invalida o usada]
    error --> ingresar
    valida -->|Si| vincular[Vincular clave al UUID y marcarla usada]
    vincular --> vigencia{Vigencia previa activa}
    vigencia -->|Si| extender[Extender un ano desde vencimiento]
    vigencia -->|No| nuevo[Activar un ano desde hoy]
    extender --> sync[Actualizar Supabase y sincronizar MySQL]
    nuevo --> sync
    sync --> contrato{Requiere contrato anual o VIP}
    contrato -->|Si| mostrar[Mostrar contrato vigente]
    mostrar --> acepta{Usuario acepta}
    acepta -->|Si| guardar[Registrar aceptacion y version]
    acepta -->|No| bloquear[Bloquear acceso]
    contrato -->|No| habilitar[Habilitar POS]
    guardar --> habilitar
```

## Operación principal del punto de venta

```mermaid
flowchart TD
    inicio[Usuario inicia sesion] --> panel[Mostrar panel segun rol y permisos]
    panel --> modulo{Modulo seleccionado}
    modulo -->|Ventas| venta[Buscar productos y agregar al carrito]
    venta --> calcular[Aplicar precios impuestos y tasa]
    calcular --> pago[Seleccionar uno o varios metodos de pago]
    pago --> registrar[Registrar venta y detalle]
    registrar --> stock[Actualizar inventario]
    stock --> comprobante[Generar ticket o factura y guardar adjuntos]
    modulo -->|Devoluciones| devolucion[Buscar venta y validar productos]
    devolucion --> reponer[Registrar devolucion y reponer inventario]
    modulo -->|Compras| compra[Seleccionar proveedor y registrar mercancia]
    compra --> costo[Actualizar costos e inventario]
    modulo -->|Creditos| credito[Seleccionar cliente y registrar deuda o abono]
    modulo -->|Caja| caja[Consultar turno y abrir o cerrar caja]
    modulo -->|Inventario| inventario[Consultar stock registrar movimientos y ajustes]
    modulo -->|Catalogos| catalogos[Administrar productos proveedores y departamentos]
    modulo -->|Facturacion| facturas[Consultar facturas pagos y documentos adjuntos]
    modulo -->|Historial| historial[Consultar ventas pagos y creditos]
    modulo -->|Reportes| reportes[Generar reportes de ventas stock cortes y estadisticas]
    modulo -->|Configuracion| config[Configurar empresa impuestos impresora y tasa]
    modulo -->|Usuarios| usuarios[Administrar usuarios roles y permisos]
    comprobante --> volver[Volver al panel]
    reponer --> volver
    costo --> volver
    credito --> volver
    caja --> volver
    inventario --> volver
    catalogos --> volver
    facturas --> volver
    historial --> volver
    reportes --> volver
    config --> volver
    usuarios --> volver
    volver --> panel
```

## Caja, cortes y respaldos

```mermaid
flowchart TD
    inicio[Solicitar operacion de caja] --> turno{Existe turno abierto}
    turno -->|No| abrir[Validar permisos y abrir turno]
    abrir --> monto[Registrar usuario hora y monto inicial]
    turno -->|Si| cerrar[Revisar movimientos y metodos de pago]
    cerrar --> confirmar[Confirmar cierre y corte]
    confirmar --> estado[Cambiar turno de Abierta a Cerrada]
    estado --> unico{Se cerro exactamente un turno}
    unico -->|No| duplicado[Evitar respaldo duplicado]
    unico -->|Si| respaldo[Crear respaldo SQL automatico]
    respaldo --> creado{Respaldo creado}
    creado -->|Si| privado[Guardar fuera del directorio publico]
    creado -->|No| error[Registrar error sin cancelar cierre]
    duplicado --> fin[Finalizar operacion de caja]
    privado --> fin
    error --> fin
    admin[Administrador solicita respaldo manual] --> permiso[Validar permisos administrativos]
    permiso --> plan{Hay plan de respaldos}
    plan -->|Si| retencion[Aplicar frecuencia y retencion]
    plan -->|No| inmediato[Generar respaldo inmediato]
    retencion --> guardar[Guardar en POS_BACKUP_DIR]
    inmediato --> guardar
    guardar --> verificar[Verificar archivo y registrar resultado]
```

## Administración y cierre de sesión

```mermaid
flowchart TD
    inicio[Usuario autenticado] --> permisos[Aplicar permisos por modulo]
    permisos --> accion{Accion seleccionada}
    accion -->|Perfil| perfil[Editar perfil o contrasena]
    accion -->|Usuarios| usuarios[Crear editar o desactivar usuarios]
    usuarios --> roles[Asignar roles y permisos]
    accion -->|Configuracion| config[Actualizar empresa impuestos o impresora]
    accion -->|Respaldos| respaldos[Configurar plan o ejecutar respaldo]
    accion -->|Limpiar sistema| limpiar[Solicitar confirmacion de accion critica]
    limpiar --> copia[Crear respaldo previo]
    copia --> confirmado{Accion confirmada}
    confirmado -->|No| cancelar[Cancelar operacion]
    confirmado -->|Si| eliminar[Eliminar datos operativos seleccionados]
    accion -->|Cerrar sesion| logout[Invalidar sesion]
    logout --> limpiarSesion[Eliminar datos temporales de sesion]
    perfil --> panel[Volver al panel]
    roles --> panel
    config --> panel
    respaldos --> panel
    cancelar --> panel
    eliminar --> panel
    limpiarSesion --> login[Mostrar login.php]
```

## Actualización del sistema

```mermaid
flowchart TD
    inicio[Administrador abre Actualizaciones] --> github[Consultar GitHub Releases]
    github --> disponible{GitHub responde}
    disponible -->|No| error[Mostrar error de conexion]
    disponible -->|Si| releases[Obtener releases publicados]
    releases --> clasificar[Clasificar estable y desarrollo]
    clasificar --> comparar[Comparar version local]
    comparar --> operacion{Operacion seleccionada}
    operacion -->|Actualizar estable| csrf[Validar CSRF]
    operacion -->|Version estable anterior| anterior[Validar que sea version anterior]
    operacion -->|Desarrollo| desarrollo[Advertir y validar administrador]
    csrf --> zip[Descargar ZIP del release]
    anterior --> zip
    desarrollo --> zip
    zip --> extension{ZipArchive disponible}
    extension -->|No| falta[Mostrar dependencia faltante]
    extension -->|Si| extraer[Extraer a carpeta temporal]
    extraer --> seguro[Validar rutas archivos y tamanos]
    seguro --> valido{Paquete seguro}
    valido -->|No| cancelar[Cancelar actualizacion]
    valido -->|Si| copia[Crear respaldo temporal]
    copia --> reemplazar[Reemplazar archivos]
    reemplazar --> conservar[Conservar conexion.php htaccess y facturas_adjuntas]
    conservar --> correcto{Instalacion correcta}
    correcto -->|Si| version[Actualizar version.json y comprobar sistema]
    correcto -->|No| restaurar[Restaurar respaldo temporal]
    version --> fin[Finalizar actualizacion]
    restaurar --> fin
```
