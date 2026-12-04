# Manual de usuario — POS System Pro

**Versión documentada:** rama `feature/licencias-supabase` (README indica versión 1.2.6)  
**Idioma:** Español  
**Público:** administradores, cajeros y personal autorizado del negocio

> Este manual describe las pantallas y flujos que están presentes en esta rama del repositorio. La disponibilidad de cada opción puede variar según el rol, los permisos asignados y la configuración de la instalación.

## Índice

1. [¿Qué permite hacer el sistema?](#1-qué-permite-hacer-el-sistema)
2. [Acceso y roles de usuario](#2-acceso-y-roles-de-usuario)
3. [Inicio y navegación](#3-inicio-y-navegación)
4. [Apertura y cierre de caja](#4-apertura-y-cierre-de-caja)
5. [Ventas y cobros](#5-ventas-y-cobros)
6. [Inventario, productos y departamentos](#6-inventario-productos-y-departamentos)
7. [Proveedores y compras](#7-proveedores-y-compras)
8. [Clientes y créditos](#8-clientes-y-créditos)
9. [Facturas, devoluciones e historial](#9-facturas-devoluciones-e-historial)
10. [Cortes, estadísticas e informes](#10-cortes-estadísticas-e-informes)
11. [Configuración del negocio](#11-configuración-del-negocio)
12. [Licencia](#12-licencia)
13. [Respaldos y actualizaciones](#13-respaldos-y-actualizaciones)
14. [Buenas prácticas y solución rápida de problemas](#14-buenas-prácticas-y-solución-rápida-de-problemas)

---

## 1. ¿Qué permite hacer el sistema?

POS System Pro es una aplicación web para operar un punto de venta y llevar el control diario de un negocio. Sus módulos cubren ventas, cobros en distintas modalidades, inventario, compras y proveedores, clientes con crédito, facturación, caja, reportes, configuración, respaldos y licencias.

La información operativa se guarda en la base de datos local MySQL/MariaDB. La integración con Supabase se utiliza para consultar y gestionar el estado de licencia de la instalación; no reemplaza la base de datos operativa del POS.

> **Imagen pendiente — vista general del sistema**  
> [ESPACIO PARA IMAGEN: menú principal y pantalla de inicio, idealmente 1200 × 700 px]

## 2. Acceso y roles de usuario

### Iniciar sesión

1. Abra la dirección web del POS que le proporcionó el administrador.
2. Ingrese su **usuario** y **contraseña**.
3. Seleccione **Iniciar sesión**.
4. Si las credenciales no son válidas, compruebe mayúsculas, teclado y usuario; el sistema mostrará un aviso de error.
5. Para terminar el trabajo, use **Salir**. En equipos compartidos, no deje una sesión abierta.

### Roles disponibles

El esquema de instalación define dos roles: **Admin** y **Cajero**. El administrador debe asignar a cada persona una cuenta individual; no se recomienda compartir credenciales.

| Rol | Uso previsto | Acciones y módulos observados en el código |
|---|---|---|
| **Admin (Administrador)** | Configuración y supervisión general del negocio. | Gestiona usuarios y permisos, parámetros fiscales y tasa, métodos de pago, personalización del ticket, respaldos y licencia; también tiene acceso administrativo a inventario, proveedores y actualizaciones. |
| **Cajero** | Operación de ventas y atención al cliente. | Trabaja con el punto de venta y, en el flujo de turno, declara fondos iniciales, abre/cierra su turno y actualiza su perfil. El corte permite filtrar por usuario. |

### Permisos y acceso a módulos

- En **Ajustes → Gestión de Usuarios**, el administrador puede crear usuarios, elegir un rol, configurar permisos disponibles, restablecer contraseñas y eliminar cuentas que no sean el administrador raíz.
- Los permisos contemplan accesos como POS, inventario, facturas, corte y configuración. Asigne solo los necesarios para el trabajo de cada persona.
- El acceso no es idéntico en todos los módulos: algunos comprueban explícitamente el rol Admin y otros requieren principalmente una sesión iniciada. Si un usuario no debe consultar o modificar un módulo, el administrador debe comprobar los permisos efectivos de la instalación y no basarse únicamente en que un enlace no aparezca en el menú.
- La licencia habilita el uso del sistema, pero **no sustituye** el control de acceso por usuario y rol.

> **Imagen pendiente — roles y permisos**  
> [ESPACIO PARA IMAGEN: formulario de creación de usuario y ventana de permisos]

## 3. Inicio y navegación

Después de iniciar sesión se accede a las pantallas permitidas para esa cuenta. El menú lateral común permite ir a **Ventas, Inventario, Corte, Estadísticas, Historial, Facturas, Proveedores, Reporte de stock, Créditos, Departamentos, Actualizaciones y Ajustes**, además de cerrar sesión. La navegación puede adaptarse al ancho de pantalla; en móviles se abre con el botón de menú.

Algunas pantallas enlazan a módulos adicionales, como compras, reportes de inventario, facturas de proveedores, historial de pagos móviles o impresión. Si una opción no aparece o devuelve acceso denegado, consulte al administrador.

> **Imagen pendiente — menú de navegación**  
> [ESPACIO PARA IMAGEN: menú lateral desplegado en escritorio y menú móvil]

## 4. Apertura y cierre de caja

### Abrir turno

1. Entre en **Control de Turno** (panel del cajero).
2. Con la caja cerrada, registre el fondo inicial que realmente queda disponible: **Monto inicial USD** y **Monto inicial en bolívares**. Si no tiene efectivo de apertura en una moneda, registre `0`.
3. Seleccione **Abrir Turno Diario**. El sistema guarda fecha, hora y usuario.
4. Una vez activo, use **Ir al Módulo de Ventas**.

Registre únicamente el dinero inicial contado. No confunda el fondo de apertura con los ingresos generados por ventas.

### Cerrar turno

1. Al terminar, vuelva al panel de turno.
2. Seleccione **Cerrar Turno e ir al Corte** y confirme.
3. El turno se cierra y se abre el reporte de corte. Al cerrar correctamente, el sistema intenta crear un respaldo automático en el servidor; si el respaldo falla, el cierre no se cancela.
4. Revise el corte y compárelo con el efectivo y los comprobantes reales antes de retirarse.

> **Imagen pendiente — apertura y cierre de caja**  
> [ESPACIO PARA IMAGEN: captura del formulario de apertura y del botón de cierre]

## 5. Ventas y cobros

### Registrar una venta

1. Abra **Ventas**. Escriba el nombre o código de barras en el buscador, o use un lector configurado como teclado. También puede abrir el buscador general con **F10**.
2. Seleccione el artículo. En productos por peso, indique gramos o kilogramos en la ventana de báscula y añádalos.
3. Compruebe cantidades, precios y stock en el detalle de la factura. Puede aumentar/disminuir cantidades, retirar renglones y aplicar descuentos cuando esté permitido.
4. Seleccione el tipo de cliente:
   - **Público General**, o
   - **Personalizado**, para capturar nombre/razón social, RIF o cédula, dirección fiscal y teléfono.
5. Elija el método de pago y complete sus datos o importes. La venta no se procesa hasta que el pago quede validado.
6. Revise el total, la moneda y el vuelto. Deje marcada la opción de impresión si desea emitir el ticket/factura.
7. Seleccione **Procesar cobro**.

El sistema permite mantener varias facturas abiertas en pestañas. **F9** crea una nueva factura; los borradores del carrito se conservan en el navegador (almacenamiento local), así que no use esa función como respaldo ni borre los datos del navegador mientras haya ventas pendientes.

### Métodos de pago presentes

La lista depende de los métodos que el administrador haya habilitado en Ajustes. En esta rama se contemplan:

- **Efectivo Bs.**: introduzca lo recibido; el POS calcula el vuelto.
- **Efectivo $**: introduzca lo recibido en dólares; se muestra el vuelto en dólares y su referencia en bolívares.
- **Pago Móvil**: indique banco emisor y referencia; confirme el pago. Los datos receptores deben estar configurados por el negocio.
- **Punto** y **BioPago**: seleccione el método y valide el pago conforme al comprobante real.
- **Multiple**: distribuya el pago entre efectivo en bolívares, dólares, punto de venta, pago móvil y BioPago. Confirme cuando el total cubra el monto; revise el vuelto si hay excedente.
- **Cashea**: registre el recargo si corresponde, el monto de la inicial, el método en que se recibe y el monto financiado. Verifique cuidadosamente la información antes de validar.
- **Crédito**: busque y seleccione un cliente registrado. El POS comprueba que el importe no supere el crédito disponible.

El POS convierte importes usando la tasa de referencia configurada. Los artículos pueden tener precio base en USD o VES; revise la tasa y los importes mostrados antes de confirmar. IVA e IGTF se aplican según la configuración y los parámetros fiscales asignados a cada artículo.

### Atajos de teclado

- **F9:** nueva factura.
- **F10:** buscador general.
- **Enter** en el campo de búsqueda: buscar/seleccionar por texto o código.
- **+ / -:** aumentar o disminuir la cantidad del último artículo cuando el foco no está en un campo de entrada.
- **Esc:** cerrar ventanas emergentes.

> **Imagen pendiente — punto de venta**  
> [ESPACIO PARA IMAGEN: carrito, búsqueda, resumen, métodos de pago y total]

## 6. Inventario, productos y departamentos

### Productos

En **Inventario**, el administrador puede buscar artículos, revisar precios en USD y Bs, stock, tipo y departamento, y registrar, editar o eliminar productos. Para crear uno, complete código, nombre, costo y precio de venta, moneda base, tipo de venta, unidad, departamento/proveedor opcional y stock inicial.

- Active **maneja inventario** para artículos con stock controlado. Desactívelo para servicios o artículos sin stock limitado.
- Configure si el artículo usa parámetros fiscales (IVA/IGTF).
- El tipo de venta puede ser unidad, granel o paquete; seleccione la unidad adecuada (por ejemplo, unidad, KG, G, M o servicio).
- El código de barras debe ser único. Si ya existe, el sistema avisa y no registra otro producto con el mismo código.
- Los movimientos de entrada y eliminación se reflejan en el historial de movimientos.
- El sistema marca existencias bajas y permite exportar productos con stock bajo a CSV.

Verifique costo, moneda, tasa, precio de venta y stock inicial antes de guardar. Eliminar un producto es una acción que puede afectar consultas posteriores; confirme que realmente corresponde.

### Departamentos y mercancía

**Departamentos** agrupa y consulta artículos por categoría. La pantalla permite buscar dentro de un departamento, exportar listas a CSV, imprimir habladores y aplicar aumentos porcentuales a departamentos o productos seleccionados. Un aumento puede calcularse sobre el precio de venta actual o sobre el costo. Revise la selección y el porcentaje antes de aplicar cambios masivos.

### Reportes de stock e inventario

El reporte de stock muestra existencias y alertas. El reporte de inventario valorizado resume unidades, kilos, inversión a costo, valor de venta proyectado y diferencia bruta por departamento. Son herramientas de consulta; revise la tasa mostrada y contraste los datos con un conteo físico.

> **Imagen pendiente — inventario**  
> [ESPACIO PARA IMAGEN: tabla de productos y formulario de alta/edición]
>
> **Imagen pendiente — departamentos y reportes de stock**  
> [ESPACIO PARA IMAGEN: departamentos, aumento masivo y reporte valorizado]

## 7. Proveedores y compras

### Registrar proveedor

En **Proveedores**, registre la empresa, RIF/cédula, teléfono y dirección. El RIF/cédula no debe repetirse. Mantenga los datos de contacto actualizados.

### Registrar compra o factura de proveedor

Según la pantalla habilitada en la instalación, registre el proveedor, número de factura y artículos recibidos con producto, cantidad y costo unitario. Al procesar el ingreso, el sistema puede aumentar el stock y dejar el movimiento asociado a la compra. Compruebe cada cantidad y costo antes de guardar.

El módulo de proveedores también contempla facturas de proveedores, archivos adjuntos (PDF o imagen) y abonos con tasa, método de pago, nota y saldo pendiente. Use la pantalla correspondiente y confirme que el saldo de la factura se actualice correctamente. No adjunte documentos que no correspondan al proveedor o factura seleccionados.

> **Imagen pendiente — proveedores y compras**  
> [ESPACIO PARA IMAGEN: alta de proveedor, ingreso de mercancía y factura recibida]

## 8. Clientes y créditos

En **Créditos**, un usuario autorizado puede registrar clientes con nombre, cédula/RIF, teléfono y límite. La tabla muestra deuda actual y crédito disponible.

1. Registre el cliente antes de vender a crédito.
2. En la pantalla Ventas, seleccione el método **Crédito** y el cliente correcto.
3. El sistema compara el total con el saldo disponible. Si no alcanza, no confirme esa operación como crédito.
4. Para cobrar una deuda, abra **Abonar**, seleccione una factura concreta o **Abono General**, introduzca el importe en Bs y/o USD y confirme.
5. Consulte **Ver Estado** para revisar el historial. Un abono general se distribuye primero entre las facturas pendientes más antiguas; uno específico se aplica a la factura elegida.

Los abonos no deben superar la deuda pendiente. Confirme el cliente, la factura, el importe y el vuelto antes de guardar. La opción de eliminar clientes debe utilizarse con precaución.

> **Imagen pendiente — clientes y créditos**  
> [ESPACIO PARA IMAGEN: listado de clientes, crédito disponible, historial y formulario de abono]

## 9. Facturas, devoluciones e historial

### Consultar facturas

En **Facturas / Historial de Facturas**, busque por número o cliente, filtre por método de pago y navegue por páginas. Desde el detalle puede revisar artículos, tasa aplicada, total en USD/Bs, medio de pago y vuelto; también puede reimprimir la factura.

### Devoluciones y anulaciones

- Para una devolución parcial, seleccione la factura, el artículo y la cantidad que se devuelve. El flujo de devolución registra el movimiento de inventario y ajusta la venta/caja conforme al proceso del sistema.
- La pantalla de facturas también presenta una acción para anular una factura. La anulación restituye existencias de los artículos y, para ventas a crédito asociadas a un cliente, ajusta su deuda.
- Realice devoluciones/anulaciones solo conforme a la política del negocio y conserve el comprobante. Revise factura, artículo, cantidad y cliente antes de confirmar; no repita la operación si ya se procesó.

El **Historial de Movimientos** permite buscar por artículo, tipo, usuario y fecha, con entradas, ajustes o eliminaciones registradas. El historial de pagos móviles permite consultar referencias cuando ese módulo esté habilitado.

> **Imagen pendiente — facturas e historial**  
> [ESPACIO PARA IMAGEN: búsqueda de facturas, detalle, devolución y movimientos de inventario]

## 10. Cortes, estadísticas e informes

### Corte de caja

En **Corte**, filtre por fecha y, si corresponde, por cajero. Revise por separado efectivo USD, efectivo Bs, ingresos digitales, créditos pendientes y datos del plan Cashea. El reporte diferencia ingresos efectivamente recibidos de importes financiados. Puede imprimirlo.

Compare los importes con el efectivo contado y los comprobantes bancarios. Los fondos iniciales se muestran aparte del ingreso por ventas. Si está configurado el envío automatizado, el sistema puede remitir un resumen por WhatsApp al cerrar/consultar el corte.

### Estadísticas y reportes

**Estadísticas** muestra indicadores como ventas del día, deuda de créditos, tasa de referencia, artículos con stock bajo, productos más vendidos y tendencia de los últimos siete días. El menú también enlaza a reportes de ventas y valorización de inventario cuando estén disponibles.

> **Nota:** el gráfico de distribución por departamento de `estadisticas.php` está representado con datos estáticos de ejemplo en esta rama; no lo use como cifra operativa real. Consulte el listado o reporte de inventario para datos del negocio.

> **Imagen pendiente — cortes y estadísticas**  
> [ESPACIO PARA IMAGEN: corte por cajero/fecha, totales por método y panel de estadísticas]

## 11. Configuración del negocio

El módulo **Ajustes** es de administración. Según los componentes habilitados, permite:

- Actualizar la tasa de cambio y activar/configurar parámetros fiscales como IVA e IGTF.
- Elegir qué métodos de pago estarán disponibles en Ventas.
- Configurar datos comerciales y elementos del ticket/factura, como nombre, identificación fiscal, mensajes e impresión.
- Configurar opciones relacionadas con pago móvil y reportes automatizados, si el servicio está preparado.
- Administrar usuarios, roles y permisos.
- Definir el recordatorio de respaldos y descargar una copia SQL.
- Consultar el estado y gestionar la activación de licencia anual.

Los impuestos, la tasa, los métodos habilitados y los datos del ticket tienen efecto directo sobre la operación. Cambie estos valores únicamente con autorización y verifique un ticket de prueba después de modificarlos.

> **Imagen pendiente — ajustes**  
> [ESPACIO PARA IMAGEN: configuración fiscal, medios de pago, ticket y usuarios]

## 12. Licencia

La rama documenta licencias **demo**, **anual** y **VIP**. La demo se crea automáticamente al realizar la primera consulta válida al servicio remoto y tiene vigencia de 15 días; volver a consultar no reinicia ese período. La licencia se vincula a un identificador UUID persistente de la instalación. Una instalación compartida por varias computadoras que usa el mismo servidor/base de datos cuenta como una instalación.

Para activar una licencia anual:

1. El **Admin** abre la sección de licencia en Ajustes y copia el UUID de esta instalación.
2. Comparte ese UUID con el proveedor de licencias por un canal privado.
3. El proveedor entrega una clave anual. El Admin la introduce en el panel y selecciona **Activar licencia anual**.
4. Revise el mensaje de resultado y el estado/fecha de vencimiento mostrados.

Las claves son de un solo uso para vincular una instalación; no las publique ni las comparta con personas no autorizadas. Una instalación vencida, suspendida o con un error de validación puede mostrar una pantalla de licencia bloqueada/suspendida/error. Contacte al administrador del sistema o proveedor y facilite el UUID y el mensaje mostrado; no intente activar desde rutas antiguas o modificar archivos de licencia manualmente.

> **Imagen pendiente — estado y activación de licencia**  
> [ESPACIO PARA IMAGEN: estado/fecha de licencia, UUID y formulario de activación]

## 13. Respaldos y actualizaciones

### Respaldos

- El cierre correcto de turno intenta crear un respaldo SQL en el servidor.
- En Ajustes, el Admin puede configurar recordatorios diarios, semanales o mensuales y descargar un respaldo manual.
- Conserve las copias fuera del equipo POS y, de ser posible, fuera del mismo disco/servidor. Limite el acceso: un SQL puede contener información sensible.
- Un recordatorio o respaldo automático no reemplaza verificar que el archivo se haya generado ni probar periódicamente una restauración.

### Actualizaciones

La sección **Actualizaciones** es exclusiva de Admin. Permite consultar versiones estables y versiones de desarrollo. Antes de actualizar, descargue un respaldo completo de base de datos y archivos, lea las notas y confirme que no haya cajeros operando. Las versiones de desarrollo pueden contener errores o incompatibilidades; para un negocio en operación, prefiera una versión estable. Si no está seguro, solicite apoyo técnico.

> **Imagen pendiente — respaldos y actualizaciones**  
> [ESPACIO PARA IMAGEN: plan de respaldos y lista de versiones disponibles]

## 14. Buenas prácticas y solución rápida de problemas

### Buenas prácticas

- Use una cuenta individual y cierre sesión al terminar.
- No comparta contraseñas, claves de licencia ni información de clientes.
- Revise los datos del cliente, productos, tasa, impuestos, método de pago y vuelto antes de procesar una venta.
- Cuente el fondo de apertura y el efectivo al cierre; compare con el corte y los comprobantes.
- Mantenga productos, códigos, stock, proveedores y límites de crédito actualizados.
- Haga respaldos antes de actualizaciones y antes de operaciones administrativas delicadas.
- No ejecute opciones de limpieza de base de datos ni elimine registros operativos sin una copia y autorización.

### Problemas frecuentes

| Situación | Qué revisar |
|---|---|
| No puedo iniciar sesión | Confirme usuario/contraseña y solicite al Admin verificar que la cuenta esté activa. |
| No veo un módulo o recibo acceso denegado | Solicite al Admin revisar rol y permisos. Algunas pantallas tienen controles de acceso propios. |
| El producto no aparece en Ventas | Revise código/nombre, estado, stock disponible y que el producto esté correctamente registrado. |
| No puedo terminar el cobro | Confirme método seleccionado, importe, referencia bancaria si aplica y que el pago esté validado. |
| El total en Bs no coincide con lo esperado | Compruebe la tasa configurada y la moneda base del producto; valide impuestos aplicables. |
| No aparece un cliente para crédito | Regístrelo en Créditos, compruebe el límite disponible y vuelva a cargar la pantalla de venta. |
| Licencia bloqueada, vencida o suspendida | Revise el aviso/estado y contacte al Admin o proveedor con el UUID de la instalación. |
| No se generó o descargó un respaldo | Pida al Admin revisar permisos, ubicación, fecha del último respaldo y registro de errores; haga un respaldo manual antes de actualizar. |
| La actualización falló | No repita a ciegas; contacte al Admin, conserve el mensaje de error y restaure solo con un respaldo verificado. |

---

## Registro de imágenes pendientes

Las indicaciones `[ESPACIO PARA IMAGEN: ...]` señalan dónde incorporar capturas de pantalla propias de la instalación. Antes de publicar el manual, use capturas sin contraseñas, claves, datos personales, números de clientes ni importes sensibles. Se recomienda recortar la imagen para mostrar solo la pantalla explicada, añadir flechas o numeración y mantener un tamaño uniforme.

## Control de cambios

- **Manual inicial:** elaborado a partir de las pantallas y flujos visibles en la rama `feature/licencias-supabase`.
- Si cambian menús, permisos, métodos de pago o procesos, actualice el manual y las capturas correspondientes.
