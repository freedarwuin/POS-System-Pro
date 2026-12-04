# Manual de usuario — POS System Pro

**Versión del manual:** 1.0  
**Sistema:** POS System Pro  
**Repositorio de referencia:** [freedarwuin/POS-System-Pro](https://github.com/freedarwuin/POS-System-Pro)

> Este manual se preparó revisando los módulos y flujos presentes en el repositorio. Los nombres de algunas opciones pueden variar según la versión instalada y los permisos configurados. Los recuadros señalados como **Espacio para imagen** se pueden reemplazar por capturas de pantalla de la instalación real.

## Contenido

1. [Objetivo y recomendaciones](#1-objetivo-y-recomendaciones)
2. [Inicio de sesión y navegación](#2-inicio-de-sesión-y-navegación)
3. [Roles y permisos de usuario](#3-roles-y-permisos-de-usuario)
4. [Módulo de ventas](#4-módulo-de-ventas)
5. [Caja, apertura, corte y cierre](#5-caja-apertura-corte-y-cierre)
6. [Inventario y productos](#6-inventario-y-productos)
7. [Departamentos y precios](#7-departamentos-y-precios)
8. [Proveedores y compras](#8-proveedores-y-compras)
9. [Clientes y créditos](#9-clientes-y-créditos)
10. [Facturas e historial](#10-facturas-e-historial)
11. [Estadísticas y reportes](#11-estadísticas-y-reportes)
12. [Ajustes y administración](#12-ajustes-y-administración)
13. [Actualizaciones y licencia](#13-actualizaciones-y-licencia)
14. [Problemas frecuentes](#14-problemas-frecuentes)

---

## 1. Objetivo y recomendaciones

POS System Pro permite registrar ventas, administrar productos e inventario, controlar turnos de caja, gestionar clientes con crédito, consultar facturas y revisar reportes. También incorpora configuración del negocio, métodos de pago, respaldos y actualizaciones.

Antes de operar:

- Confirme con la persona administradora qué usuario y rol le corresponden.
- Verifique que la tasa de cambio y los parámetros fiscales estén actualizados.
- No comparta su contraseña ni deje la sesión abierta en un equipo compartido.
- Revise los datos antes de confirmar cobros, abonos, devoluciones o anulaciones.
- Las devoluciones y anulaciones afectan inventario y saldos; realícelas solo siguiendo el procedimiento interno del negocio.
- El sistema tiene funciones de respaldo, pero el negocio debe conservar copias protegidas y comprobar que puedan restaurarse.

## 2. Inicio de sesión y navegación

### 2.1 Iniciar sesión

1. Abra la dirección web del POS indicada por el administrador.
2. Escriba su **usuario** y **contraseña**.
3. Seleccione **Iniciar sesión**.
4. Si las credenciales no son aceptadas, revise que el usuario esté escrito correctamente y solicite ayuda al administrador si el problema continúa.

**Espacio para imagen — Pantalla de inicio de sesión**

> Agregar aquí una captura de `login.php`, ocultando nombres de usuario, contraseñas y datos privados.

### 2.2 Navegar entre módulos

El menú lateral sirve para abrir los módulos disponibles para la cuenta. En la navegación habitual se encuentran Ventas, Inventario, Corte, Estadísticas, Historial, Facturas, Proveedores, Reporte de stock, Créditos, Departamentos, Actualizaciones y Ajustes. Algunas opciones pueden no mostrarse o no estar habilitadas para todos los usuarios.

En pantallas pequeñas, use el botón de menú para abrir o cerrar la navegación. Para salir, seleccione **Salir**.

**Espacio para imagen — Menú principal**

> Agregar una captura del menú lateral de la versión instalada.

## 3. Roles y permisos de usuario

El esquema de usuarios del sistema contempla dos roles principales: **Admin** y **Cajero**. Además del rol, la pantalla de Ajustes ofrece casillas para asignar acceso a módulos a cada cuenta.

### 3.1 Administrador (Admin)

Es el rol destinado a la administración general. En el código del repositorio, acciones como abrir Ajustes, gestionar usuarios, administrar inventario y proveedores, consultar ciertos reportes y ejecutar actualizaciones están restringidas explícitamente a Admin.

Responsabilidades habituales:

- Crear usuarios, asignarles un rol y configurar sus permisos.
- Mantener la configuración del negocio, tasa de cambio e impuestos.
- Administrar productos, proveedores, inventario y métodos de pago.
- Descargar respaldos y coordinar actualizaciones.
- Revisar la bitácora y supervisar ventas, créditos y cortes.

### 3.2 Cajero

Es el rol de operación diaria. El flujo previsto incluye iniciar o cerrar su turno, declarar los fondos iniciales, registrar ventas y consultar el corte. El panel del cajero también permite actualizar el nombre de usuario o cambiar la contraseña de su propio perfil.

El acceso efectivo a otros módulos depende de la configuración instalada y de las restricciones de cada pantalla.

### 3.3 Permisos por módulo

En **Ajustes → Gestión de Usuarios → Configurar Permisos**, el administrador puede encontrar opciones para:

| Permiso mostrado | Uso del módulo |
|---|---|
| Ventas | Registrar ventas y cobros. |
| Inventario | Consultar y administrar productos y existencias. |
| Corte | Consultar el resumen de caja. |
| Estadísticas | Consultar indicadores y gráficos. |
| Historial | Revisar movimientos registrados. |
| Facturas | Consultar, imprimir y gestionar facturas y devoluciones. |
| Ajustes | Acceder a la configuración del sistema. |
| Proveedores | Administrar proveedores y facturas de compra. |
| Créditos | Consultar clientes, deudas y abonos. |
| Departamentos | Consultar productos agrupados y administrar precios por grupo. |
| Usuarios | Gestionar cuentas y permisos. |

Para asignar permisos: abra la configuración del usuario, marque únicamente los módulos necesarios y guarde los cambios. Para reducir riesgos, otorgue solo los accesos que cada puesto necesite.

> **Importante sobre los permisos:** el repositorio contiene tanto el rol como una lista de permisos por módulo, pero la comprobación de acceso no es uniforme en todas las páginas. Algunas se restringen por rol y otras validan principalmente que haya una sesión iniciada. Por eso, las casillas de permisos no deben considerarse por sí solas una garantía de seguridad. El administrador debe probar los accesos en la instalación concreta y mantener el software actualizado.

**Espacio para imagen — Gestión de usuarios y permisos**

> Agregar una captura de Ajustes con el modal de permisos abierto. Ocultar usuarios reales y datos sensibles.

### 3.4 Crear, cambiar o retirar una cuenta

Estas tareas corresponden al administrador:

1. Abra **Ajustes**.
2. En **Gestión de Usuarios**, complete el usuario, contraseña y rol.
3. Cree la cuenta y luego configure sus permisos por módulo.
4. Para cambiar el acceso, edite los permisos o restablezca la contraseña desde la misma sección.
5. Si una persona deja de usar el sistema, retire su acceso según las políticas del negocio. La cuenta raíz `admin` está protegida contra eliminación en el código de gestión.

## 4. Módulo de ventas

El módulo de ventas permite armar una o varias facturas, buscar productos, calcular los importes y registrar diferentes formas de pago. La pantalla principal muestra la tasa de referencia y el resumen del cobro.

### 4.1 Registrar una venta

1. Busque el producto por nombre o código de barras. También puede usar el buscador general (F10).
2. Seleccione el producto para agregarlo a la factura. En productos vendidos por peso, indique la cantidad o el peso solicitado.
3. Revise las cantidades, precios, descuentos y subtotal. El sistema controla que no se agregue más cantidad que la disponible en stock.
4. Elija **Público General** o complete los datos del cliente para una factura personalizada.
5. Seleccione el método de pago y siga la ventana correspondiente:
   - **Efectivo en dólares o bolívares:** indique el monto recibido y verifique el vuelto.
   - **Pago Móvil:** seleccione el banco emisor e ingrese la referencia.
   - **Punto de Venta o BioPago:** confirme el método usado.
   - **Pago múltiple:** distribuya el monto entre los métodos disponibles y compruebe que el pago cubra el total.
   - **Crédito:** seleccione un cliente registrado y confirme que tenga crédito disponible.
   - **Cashea:** complete el recargo, la inicial y el método usado para recibirla; revise el saldo financiado.
6. Si corresponde, deje activa la opción de imprimir el comprobante.
7. Confirme primero la validación del pago y luego seleccione **Procesar cobro**.
8. Espere el mensaje de venta exitosa antes de iniciar otra operación.

Atajos disponibles en la pantalla de ventas: **F9** crea una factura nueva, **F10** abre el buscador, **Esc** cierra ventanas emergentes y **+ / -** ajusta la cantidad del último artículo cuando el foco lo permite.

**Espacio para imagen — Pantalla de ventas y carrito**

> Agregar una captura con productos de ejemplo y datos ficticios.

**Espacio para imagen — Selección de método de pago**

> Agregar una captura de la ventana de pago, sin referencias bancarias reales.

### 4.2 Consideraciones para cobrar

- Compruebe la tasa mostrada antes de iniciar el cobro, especialmente cuando se reciban pagos en distintas monedas.
- Confirme el importe recibido y el vuelto con el cliente.
- En Pago Móvil, registre la referencia correcta y valide el pago según el procedimiento del negocio.
- No seleccione Crédito sin asignar al cliente correcto.
- Una factura abierta en una pestaña de venta puede conservar temporalmente su contenido en el navegador; complete o cierre las operaciones pendientes siguiendo el procedimiento del local.

## 5. Caja, apertura, corte y cierre

### 5.1 Abrir un turno

Cuando la caja está cerrada, el panel de turno solicita el fondo inicial en dólares y bolívares. Registre los montos físicos reales y seleccione **Abrir Turno Diario**. La apertura permite continuar al módulo de ventas.

**Espacio para imagen — Apertura de turno**

> Agregar una captura del panel de turno con montos de ejemplo, no valores reales.

### 5.2 Consultar el corte

En **Corte**, puede filtrar el resumen por fecha y, cuando se requiera, por usuario. El informe separa efectivo, pagos digitales, créditos y montos financiados mediante Cashea. También puede imprimirse.

El fondo inicial se muestra aparte de los ingresos de las ventas. Compare los importes esperados con el efectivo y los comprobantes reales antes de dar por finalizado el turno.

**Espacio para imagen — Reporte de corte**

### 5.3 Cerrar un turno

1. Termine de registrar las operaciones del turno.
2. Revise el corte y verifique efectivo, pagos digitales, créditos, devoluciones y fondo inicial.
3. Desde el panel de turno, seleccione **Cerrar Turno e ir al Corte** y confirme.
4. El cierre registra la hora de finalización y el sistema intenta generar un respaldo automático en el servidor.
5. Revise el corte final y comunique cualquier diferencia al administrador.

El respaldo automático no reemplaza los respaldos descargables ni la copia externa periódica.

**Espacio para imagen — Confirmación de cierre**

## 6. Inventario y productos

El módulo **Inventario** permite consultar, buscar, registrar y editar productos, administrar departamentos y actualizar la tasa que se muestra en esta pantalla. En el código consultado, Inventario está restringido al rol Admin.

### 6.1 Registrar un producto

1. Seleccione **Nuevo Producto**.
2. Complete código, nombre, departamento (si aplica) y proveedor asociado (si aplica).
3. Indique moneda base, tipo de venta y unidad de medida.
4. Registre costo, precio de venta y stock inicial.
5. Defina si el artículo controla inventario y si aplica parámetros fiscales.
6. Guarde el artículo y compruebe que aparece en el listado.

El sistema contempla artículos por unidad, granel o paquete; unidades como KG, G, M y servicio; precios base en USD o VES; y productos que no manejan existencias (por ejemplo, servicios).

**Espacio para imagen — Formulario de nuevo producto**

### 6.2 Buscar, editar o eliminar

- Use el buscador para localizar un artículo por nombre o código.
- Revise precio, moneda, departamento, stock y condición fiscal antes de editar.
- Al actualizar el stock, indique la cantidad correcta y compruebe el resultado en el listado.
- Eliminar un producto es una acción que afecta el catálogo; hágalo solo si está autorizado y según el procedimiento del negocio.

### 6.3 Alertas y movimientos de stock

El inventario identifica productos con stock bajo (la pantalla de inventario muestra alerta cuando hay 5 unidades o menos; los reportes y estadísticas también pueden usar umbrales distintos). Puede exportar un reporte de stock bajo. El historial de movimientos permite revisar entradas, ajustes, eliminaciones, fecha, usuario y detalle.

Las ventas descuentan existencias y las compras/devoluciones pueden incrementarlas. Verifique movimientos inusuales con el administrador.

**Espacio para imagen — Listado de inventario y alerta de stock**

**Espacio para imagen — Historial de movimientos**

## 7. Departamentos y precios

En **Departamentos** se pueden visualizar productos agrupados, buscar artículos dentro de un grupo y exportar listados. También ofrece herramientas de aumento de precios por departamento o por productos seleccionados, calculadas sobre el precio de venta actual o el costo.

1. Revise cuidadosamente los departamentos o artículos seleccionados.
2. Introduzca el porcentaje y el modo de cálculo.
3. Compruebe el alcance antes de confirmar; un cambio masivo puede afectar muchos precios.
4. Para cambios importantes, siga la política de autorización del negocio y guarde un respaldo antes de proceder.

**Espacio para imagen — Listado de departamentos**

**Espacio para imagen — Ventana de ajuste masivo de precios**

## 8. Proveedores y compras

### 8.1 Administrar proveedores

En **Proveedores**, se registra y consulta información como empresa, RIF/cédula, teléfono y dirección. El repositorio limita esta página al rol Admin.

Para registrar uno, complete sus datos y guarde. Antes de crear un proveedor, compruebe que no exista ya con el mismo documento de identificación.

**Espacio para imagen — Gestión de proveedores**

### 8.2 Registrar factura de compra o recepción de mercancía

La gestión de proveedores incluye flujos para registrar facturas, artículos recibidos y abonos. Según la pantalla disponible en la instalación:

1. Seleccione el proveedor y escriba el número de factura y la fecha.
2. Agregue los productos recibidos, cantidades y costos.
3. Adjunte el documento de respaldo si la pantalla lo permite.
4. Revise los datos y confirme el registro.
5. Compruebe que el stock se haya actualizado y que la factura aparezca con el saldo/estado correspondiente.
6. Registre abonos con el método y montos correctos; no exceda el saldo pendiente.

**Espacio para imagen — Registro de factura de proveedor y artículos recibidos**

**Espacio para imagen — Abono a factura de proveedor**

## 9. Clientes y créditos

El módulo **Créditos** administra clientes con límite de crédito, deuda actual, crédito disponible, historial y abonos. Un cliente también puede seleccionarse durante una venta a crédito.

### 9.1 Registrar un cliente

1. Seleccione **Nuevo Cliente**.
2. Complete nombre, cédula/RIF, teléfono y límite autorizado.
3. Guarde y confirme que el cliente aparece en la tabla.

El límite debe ser aprobado por la persona responsable del negocio. El crédito disponible se calcula restando la deuda actual al límite.

### 9.2 Consultar deuda y registrar un abono

1. Busque el cliente por nombre, cédula o teléfono.
2. Revise límite, deuda y saldo disponible.
3. Abra **Ver Estado** para consultar el historial o seleccione **Abonar**.
4. Elija una factura específica o un abono general.
5. Ingrese el monto en bolívares, dólares o ambos, según corresponda.
6. Compruebe el equivalente calculado y confirme el pago.

Los abonos generales se aplican a facturas pendientes empezando por la más antigua. Si se selecciona una factura, el pago se vincula a esa factura. Conserve el comprobante del pago según las reglas del negocio.

**Espacio para imagen — Listado de clientes y saldos**

**Espacio para imagen — Registro de abono**

## 10. Facturas e historial

### 10.1 Historial de facturas

En **Facturas** o **Historial de Facturas** se pueden buscar ventas por número o cliente, filtrar por método de pago, revisar el detalle, reimprimir y procesar devoluciones según las opciones habilitadas.

Para una devolución parcial, localice la factura, seleccione el artículo y cantidad que se devuelve, confirme la operación y compruebe el ajuste de inventario y caja. Para anular una factura completa, confirme cuidadosamente el número y el motivo: el sistema puede reponer las existencias y ajustar la deuda asociada.

**Espacio para imagen — Búsqueda en historial de facturas**

**Espacio para imagen — Detalle de factura y devolución**

### 10.2 Historial de movimientos

El historial permite filtrar movimientos por texto y fecha. Úselo para verificar entradas, ajustes y otros cambios relacionados con el inventario. La información puede incluir producto, cantidad, motivo y usuario.

**Espacio para imagen — Filtros del historial**

## 11. Estadísticas y reportes

### Estadísticas

El tablero de **Estadísticas** presenta indicadores como ventas del día, cuentas por cobrar, tasa de referencia, artículos en alerta, productos más vendidos y tendencia semanal. Úselo como resumen de gestión; para conciliaciones, revise el detalle de facturas y el corte correspondiente.

### Reportes de stock e inventario

Los reportes pueden resumir unidades y kilos por departamento, inversión estimada y valor de venta proyectado. Las cifras dependen de la tasa configurada y de los datos registrados en productos.

**Espacio para imagen — Tablero de estadísticas**

**Espacio para imagen — Reporte valorizado de inventario**

## 12. Ajustes y administración

La pantalla **Ajustes** funciona como centro de control y, en el código revisado, está destinada a Admin. Puede incluir:

- **Finanzas y parámetros fiscales:** tasa de cambio, habilitación y porcentaje de IVA/IGTF.
- **Métodos de pago visibles:** decide cuáles aparecen disponibles en Ventas.
- **Gestión de usuarios:** alta de usuarios, cambio de rol, permisos y restablecimiento de contraseña.
- **Personalización del ticket:** datos y mensajes que aparecen en el comprobante.
- **Respaldos:** plan de recordatorios y descarga de una copia SQL.
- **Bitácora de auditoría:** consulta de los eventos recientes registrados.
- **Datos de pago móvil y otros ajustes:** disponibles según la configuración instalada.

Cambie parámetros financieros únicamente con autorización. Después de guardar, realice una comprobación controlada antes de operar con clientes.

**Espacio para imagen — Centro de control/Ajustes**

**Espacio para imagen — Parámetros fiscales y métodos de pago**

### Respaldos

El administrador puede descargar una copia SQL desde Ajustes. El sistema también intenta crear un respaldo al cerrar caja. Guarde las copias fuera del equipo POS, limite quién puede acceder a ellas y programe pruebas de restauración con soporte técnico.

## 13. Actualizaciones y licencia

La opción **Actualizaciones** permite al administrador revisar e instalar versiones disponibles. Antes de actualizar:

1. Descargue un respaldo de la base de datos y de los archivos importantes.
2. Revise la versión y sus notas.
3. Realice la actualización en un horario autorizado.
4. Compruebe que ventas, inventario y facturación funcionen después del proceso.

El estado de licencia puede mostrarse en el menú lateral. Si aparece vencida, suspendida o con error, contacte a la persona administradora o al proveedor. No intente modificar archivos o datos de licencia para evitar el bloqueo.

**Espacio para imagen — Aviso de actualización o estado de licencia**

## 14. Problemas frecuentes

| Situación | Qué hacer |
|---|---|
| No puedo iniciar sesión | Compruebe usuario y contraseña. Si persiste, solicite al administrador verificar que la cuenta esté activa o restablecer la clave. |
| No encuentro un producto | Busque por nombre o código. Si no aparece, pida al administrador revisar el catálogo y el stock. |
| El sistema indica stock insuficiente | Revise la existencia en Inventario y confirme la cantidad solicitada. No continúe con una cantidad incorrecta. |
| No aparece un método de pago | El administrador puede revisar cuáles métodos están habilitados en Ajustes. |
| El crédito no alcanza | Revise el cliente, el límite, la deuda y el saldo disponible; solicite autorización si hace falta modificar el límite. |
| La tasa parece incorrecta | Detenga la operación y solicite al administrador verificar la tasa configurada antes de cobrar. |
| No se imprime el comprobante | Compruebe la impresora y la conexión. Informe al administrador si la configuración o el equipo falla. |
| Hay diferencia en el corte | Compare el fondo inicial con ingresos, vueltos, pagos digitales, devoluciones y créditos; comunique la diferencia antes de cerrar. |
| Ocurrió una devolución o anulación por error | Informe inmediatamente al administrador. No intente compensarla con otra venta sin autorización. |

### Soporte

- Responsable del sistema: ______________________________
- Teléfono: ____________________________________________
- Correo: ______________________________________________
- Horario: _____________________________________________

---

## Registro de imágenes pendientes

Para completar el manual con la apariencia exacta del POS instalado, se recomienda capturar estas pantallas sin información real de clientes ni pagos:

1. Inicio de sesión y menú principal.
2. Panel de turno: apertura y turno activo.
3. Venta con carrito, cliente y métodos de pago.
4. Inventario, formulario de producto y alertas.
5. Departamentos y cambio masivo de precios.
6. Proveedores, registro de factura de compra y abono.
7. Créditos: ficha de cliente, estado de cuenta y abono.
8. Historial de facturas, detalle y devolución.
9. Corte, estadísticas y reporte de inventario.
10. Ajustes y pantalla de permisos de usuarios.
