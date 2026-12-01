# Gestión de servicios tecnológicos

La empresa recibe solicitudes por teléfono, mensajes y visitas. Necesita saber quién pidió ayuda, qué empleado lo atiende y en qué estado está el trabajo.

[Aplicación en línea](https://gestionservicioswebedward.alwaysdata.net/) · [Instalación desde una descarga](#primera-prueba-en-otro-equipo)

## Dónde está cada cosa

| Carpeta | Contenido |
|---|---|
| `public/` | Pantallas PHP y archivos de diseño e interactividad en `css/` y `js/`. |
| `app/` | Conexión, sesiones y permisos, formularios y lógica compartida. |
| `base-de-datos/` | Esquema SQL y migraciones para instalaciones existentes. |
| `herramientas/` | Datos y comprobaciones con Python, y comandos PHP de mantenimiento de cuentas. |
| `documentacion/` | Informe, diagrama y capturas. |

## Una solicitud de ejemplo

| Quién | Qué hace | Estado de la solicitud |
|---|---|---|
| Ana, cliente | Pide una revisión porque su computadora se apaga sola. | Pendiente |
| Administrador | Asigna la solicitud a Luis, empleado de soporte. | Pendiente |
| Luis | Comienza la revisión. | En proceso |
| Luis | Termina la revisión y registra el cambio. | Finalizada |
| Ana | Consulta el resultado y las fechas de los cambios. | Finalizada |

Si Luis necesita una respuesta de Ana para continuar, puede marcar **En espera** y luego volver a **En proceso**.

## Acceso de clientes disponible

En la portada, **Crear cuenta** pide nombre, correo y contraseña. Después de registrarte, inicia sesión para abrir **Inicio**. **Cerrar sesión** está arriba y te devuelve al formulario de entrada.

El registro crea una cuenta con el rol de cliente en `usuarios`. En **Mi ficha**, escribe tu identificación y teléfono y pulsa **Guardar ficha**. La primera vez se crea tu ficha en `clientes`. El nombre y el correo se toman de tu cuenta.

La [documentación de la materia](documentacion/) reúne el análisis del problema, el informe técnico, el diagrama de datos y las capturas.

## Panel principal

Después de ingresar se abre **Inicio**. El menú marca la sección actual y cambia según el rol. El administrador tiene accesos a Solicitudes, Clientes, Empleados, Servicios y Reportes. El empleado ve sus trabajos abiertos y accede a **Mis solicitudes**. El cliente ve el estado de su último pedido si lo tiene y puede abrir **Mis solicitudes** o **Mi ficha**.

## Consultar clientes como administrador

En este equipo, abre [Iniciar sesión](http://127.0.0.1:8000/entrar.php) con el correo `admin@soporte.test`. Para copiar su contraseña, ejecuta en PowerShell:

```powershell
(Import-Clixml "$env:LOCALAPPDATA\WebProyecto\admin-web.xml").GetNetworkCredential().Password | Set-Clipboard
```

Pega la contraseña y pulsa **Entrar**. En **Clientes**, escribe parte del nombre, identificación o teléfono. Al borrar el texto vuelves al listado sin filtros. El botón **Buscar** también funciona con JavaScript desactivado. Los resultados se muestran de 20 en 20.

Para atender una llamada, pulsa **Registrar cliente**. Escribe el nombre, la identificación y el teléfono. El correo y la dirección son opcionales. **Guardar cliente** crea solo la ficha y vuelve al listado con la identificación en el buscador. La persona no necesita contraseña.

Para actualizar una ficha, busca al cliente, pulsa **Editar**, cambia el dato y pulsa **Guardar cambios**. Si la ficha tiene una cuenta web vinculada, el nombre y el correo son de solo lectura.

Si un cliente registrado por teléfono o en persona crea una cuenta web, abre **Editar** en su ficha activa. En **Vincular cuenta web**, verifica la identidad, escribe el correo de la cuenta y pulsa **Enviar enlace de confirmación**. El enlace vence en 30 minutos y se puede usar una vez. Los pedidos anteriores aparecen en **Mis solicitudes** después de que el cliente pulse **Confirmar vinculación**. En local los correos se guardan en el mismo buzón que los de recuperación.

Para desactivar una ficha, pulsa **Desactivar**, revisa el nombre y la identificación y elige **Confirmar desactivación** o **Cancelar**. La ficha desactivada sigue disponible en el buscador con su estado visible, conserva sus solicitudes e historial y queda bloqueada para edición.

Si el cliente regresa, busca su ficha, pulsa **Reactivar** y luego **Confirmar reactivación**. Volverá a aparecer **Editar** y se conservará el historial.

En **Clientes**, abre **Ver solicitudes** para consultar los pedidos de una ficha, incluidas las solicitudes finalizadas. El acceso también está disponible para fichas desactivadas o sin cuenta web. Cada cliente ve sus propios pedidos en **Mis solicitudes** y cada empleado ve los que tiene asignados.

En otra instalación, configura las variables de conexión y ejecuta `php herramientas/crear-admin.php tu-correo@example.com` en la consola. Usa un correo nuevo y guarda la contraseña que devuelve. El registro desde la web siempre crea clientes.

## Empleados

Desde **Empleados**, el administrador registra al empleado con su nombre, correo, contraseña inicial, especialidad y disponibilidad. Desde el listado puede editar su ficha o consultar sus solicitudes asignadas. La disponibilidad indica si puede recibir trabajo nuevo. Un empleado puede seguir consultando sus asignaciones al marcarlo como no disponible.

En **Empleados**, escribe parte del nombre o elige una opción de disponibilidad y pulsa **Buscar**. El listado muestra 20 resultados por página.

Si el empleado deja la empresa, pulsa **Desactivar cuenta**. Si tiene solicitudes abiertas, la página muestra cuáles debes reasignar antes de confirmar. La cuenta pierde el acceso y sus trabajos anteriores siguen disponibles para el administrador.

El empleado entra con su correo y contraseña. **Mis solicitudes** muestra sus trabajos con cliente, servicio, descripción, prioridad y estado. Si aún no tiene asignaciones, verá la lista vacía.

## Solicitudes

Con una ficha activa, el cliente pulsa **Nueva solicitud** desde **Inicio** o **Mis solicitudes**. Elige un servicio, una prioridad y describe lo que necesita. La solicitud empieza **Pendiente**. El listado se abre por separado del formulario.

Desde **Inicio** o **Solicitudes**, el administrador puede registrar un pedido recibido por teléfono o en persona. En **Nueva solicitud**, elige la ficha activa del cliente, incluso si se registró sin cuenta web. Completa el servicio, la prioridad y la descripción. Después puede asignar el pedido a un empleado disponible, que verá el trabajo en **Mis solicitudes**.

El empleado responsable abre la ficha, selecciona **Nuevo estado** y pulsa **Guardar estado**. Cada cambio registra el estado anterior y el nuevo, quién lo hizo y cuándo.

Pulsa el número de la solicitud para abrir la ficha con el cliente, el servicio, la prioridad, el responsable y el historial. Desde allí, el administrador puede **Asignar** un responsable disponible a una solicitud pendiente o **Reasignar** un trabajo abierto. El historial registra el responsable anterior, el nuevo y quién hizo el cambio. El trabajo pasa a la lista del nuevo responsable.

La ficha muestra cuándo se creó el pedido y, si está finalizado, cuándo se cerró por última vez según su historial. Si vuelve a abrirse, el campo indica **Pendiente de finalizar**.

Al seleccionar **Finalizada**, el empleado puede escribir una **Nota de cierre (opcional)** para explicar qué hizo. Si la deja en blanco, puede finalizar el pedido igualmente. Las notas que se escriban se muestran en el historial.

Para continuar un trabajo finalizado, el administrador abre su ficha y pulsa **Reabrir solicitud**. Si el responsable sigue activo, el trabajo vuelve a **En proceso**. Si el responsable dejó la empresa o el trabajo estaba sin asignar, vuelve a **Pendiente** para que se asigne a alguien disponible. El historial conserva los cierres anteriores y registra quién lo reabrió.

Usa **Filtrar por estado** y **Filtrar por prioridad** y pulsa **Buscar**. Los filtros se aplican a todas las solicitudes que puedes consultar. El listado muestra 20 resultados por página, con las solicitudes más recientes primero. **Limpiar filtros** vuelve al listado sin filtros.

Para encontrar una solicitud por su número, escribe, por ejemplo, **30** o **#30** en **Buscar por número de solicitud**. La búsqueda se combina con los demás filtros de tu cuenta.

En el listado del administrador, **Pendientes sin responsable** muestra los pedidos pendientes que todavía no tienen responsable. **En espera** se usa para un trabajo pausado. Los colores de estado y prioridad también llevan el nombre escrito.

## Servicios

El administrador abre **Servicios**, escribe el nombre y el precio, añade una descripción si hace falta y pulsa **Guardar servicio**. El servicio aparece en el catálogo público por su nombre y queda disponible en **Nueva solicitud**.

## Recuperación de contraseña

En el ingreso, abre **¿Olvidaste tu contraseña?**, escribe el correo de la cuenta y pulsa **Enviar enlace**. El enlace vence en 30 minutos, se puede usar una vez y permite elegir una nueva contraseña.

Al cambiar la contraseña, las otras sesiones de esa cuenta pierden el acceso y deben iniciar sesión de nuevo. El ingreso permite hasta 5 intentos por correo y 30 por IP en cada período de 15 minutos. Un ingreso correcto limpia el contador de ese correo. La recuperación admite hasta 3 solicitudes por correo y 15 por IP en el mismo período, y mantiene el mismo mensaje en pantalla.

- **En este equipo**, abre `%LOCALAPPDATA%\WebProyecto\buzon` en el Explorador de archivos. Abre el mensaje `.eml` más reciente correspondiente a tu correo y copia el enlace al navegador. Los mensajes de prueba se guardan en el equipo.
- **Al publicar**, aplica el esquema actualizado de `base-de-datos/base.sql` y configura `APP_URL` con la URL HTTPS pública y `CORREO_REMITENTE` con una dirección de envío autorizada. El alojamiento debe tener configurado el envío con `mail()` de PHP.

## Reportes

El administrador abre **Reportes** desde el menú. La página cuenta todas las fichas registradas, incluidas las desactivadas, y muestra las solicitudes por estado, los servicios por cantidad de solicitudes y los trabajos asignados y finalizados de cada empleado. Al recargar, las cifras se calculan con los datos actuales.

## Prueba de reportes con Python

La clase `Solicitud` aplica las reglas de asignación y guarda el cambio de estado con su historial en una sola operación. La clase `Empleado` reúne el registro y la edición de la cuenta y la ficha laboral. Las pantallas validan los formularios y muestran el resultado.

El script de Python usa únicamente la biblioteca estándar y permite comprobar los indicadores del reporte.

1. Genera el SQL con `python herramientas/datos-prueba.py --generar datos-prueba.sql`. Desde PowerShell, cárgalo en un servidor MySQL donde el nombre `gestion_servicios_prueba` esté libre:

   ```powershell
   mysql --default-character-set=utf8mb4 -u root -p "--execute=$(Get-Content -Raw -Encoding utf8 datos-prueba.sql)"
   ```

2. En una consola aparte ejecuta `$env:DB_NOMBRE = 'gestion_servicios_prueba'` y configura `DB_USUARIO` y `DB_CLAVE` con una cuenta MySQL que tenga permisos en esa base. Crea un administrador web con `php herramientas/crear-admin.php admin@prueba.test` y abre el servidor de prueba con `php -S 127.0.0.1:8011 -t public`. La aplicación habitual usa `gestion_servicios` cuando no se establece `DB_NOMBRE`.
3. Configura `PRUEBA_CORREO` y `PRUEBA_CLAVE` en la consola con los datos del administrador de prueba. Ejecuta `python herramientas/datos-prueba.py --comprobar http://127.0.0.1:8011`. Python entra y verifica los totales, estados, servicios y cifras por empleado en el reporte. También puedes guardar la página como HTML y usar `--verificar reporte.html`.
4. Para probar el cambio, genera una contraseña de prueba para Luis con `php herramientas/restablecer-clave.php luis@prueba.test` en la consola de la base aislada. Entra como Luis y finaliza la solicitud 2. Ejecuta de nuevo la comprobación de Python con `--tras-finalizar`.

## Permisos previstos para el sistema completo

- **Cliente:** crea solicitudes y consulta su propio historial.
- **Empleado:** consulta y actualiza las solicitudes que le asignaron.
- **Administrador:** gestiona clientes y empleados, asigna solicitudes y consulta reportes.

## Base de datos

```mermaid
erDiagram
    usuarios |o--o| clientes : "da acceso a"
    usuarios ||--o| empleados : "da acceso a"
    clientes ||--o{ solicitudes : crea
    servicios ||--o{ solicitudes : clasifica
    empleados |o--o{ solicitudes : atiende
    solicitudes ||--o{ historial : "tiene cambios en"
    usuarios ||--o{ historial : "registra cambios en"
    empleados |o--o{ historial : "figura como responsable anterior"
    empleados |o--o{ historial : "figura como responsable nuevo"
    usuarios ||--o| recuperaciones : "solicita un enlace"
    usuarios ||--o{ vinculaciones_clientes : "recibe confirmaciones"
    clientes ||--o| vinculaciones_clientes : "espera confirmación"
```

En el ejemplo, **Ana** pertenece a clientes, **Luis** a empleados y **Revisión de computadora** a servicios. Una fila de solicitudes une esos datos. Cada cambio de estado agrega una fila al historial. Una solicitud puede empezar sin empleado y un cliente que llama puede registrarse sin cuenta web.

En una base anterior a la ficha de detalle, aplica una sola vez `base-de-datos/migraciones/001-historial-asignaciones.sql` seleccionando la base del proyecto. Las instalaciones nuevas reciben esas columnas directamente desde `base-de-datos/base.sql`.

Para una base creada antes de las notas de cierre, aplica una sola vez `base-de-datos/migraciones/002-nota-cierre.sql`.

Para activar los límites en una instalación existente, ejecuta `base-de-datos/migraciones/003-limites-de-acceso.sql` en la base del proyecto. Después de actualizar, las sesiones creadas antes de la verificación de contraseña deberán iniciar sesión otra vez.

Para habilitar la confirmación de fichas por correo en una instalación existente, aplica `base-de-datos/migraciones/004-vinculaciones-clientes.sql` en la base del proyecto.

## Abrir el proyecto en este equipo

Abre **Abrir Web Proyecto** en el escritorio o visita [la página local](http://127.0.0.1:8000/). Debe aparecer **Revisión de computadora**.

Después de reiniciar Windows, abre PowerShell en la carpeta del proyecto y ejecuta este bloque. Deja esa ventana abierta mientras trabajas.

```powershell
$config = "$env:LOCALAPPDATA\WebProyecto"
Start-Process "$env:LOCALAPPDATA\Programs\MySQL-8.4\bin\mysqld.exe" -ArgumentList "--defaults-file=`"$config\my.ini`"" -WindowStyle Hidden
$cuenta = Import-Clixml "$config\web_proyecto.xml"
$env:DB_USUARIO = $cuenta.UserName
$env:DB_CLAVE = $cuenta.GetNetworkCredential().Password
php -S 127.0.0.1:8000 -t public
```

La contraseña de la cuenta local del proyecto está cifrada para tu usuario de Windows. La cuenta administradora de MySQL está guardada de la misma forma en `root.xml`, en esa misma carpeta de configuración.

## Primera prueba en otro equipo

1. Descarga y extrae el proyecto. Abre PowerShell en la carpeta que contiene `README.md`.
2. Instala PHP 8 con la extensión `pdo_mysql` y un servidor MySQL o MariaDB con su cliente de consola. En Windows, si PHP aún no tiene `php.ini`, copia `php.ini-development` como `php.ini`. Activa `extension_dir = "ext"` y `extension=pdo_mysql` quitando el signo `;` inicial. Ejecuta `php -m` para confirmar que aparece `pdo_mysql` y deja el servidor de base de datos en marcha.
3. Ejecuta `mysql -u root -p` e introduce la contraseña de tu servidor local. Dentro del cliente SQL, ejecuta `SOURCE base-de-datos/base.sql` y después `exit`. En una instalación de MariaDB cuyo cliente se llame `mariadb`, usa `mariadb -u root -p`.
4. En la misma carpeta, configura la conexión, crea el primer administrador y arranca la aplicación. Cambia el correo de ejemplo por el que quieras usar en tu copia. Guarda la contraseña que muestra el comando PHP.

```powershell
$cuenta = Get-Credential -UserName root -Message "Cuenta local de MySQL"
$env:DB_USUARIO = $cuenta.UserName
$env:DB_CLAVE = $cuenta.GetNetworkCredential().Password
php herramientas/crear-admin.php admin@soporte.test
php -S 127.0.0.1:8000 -t public
```

5. Abre [la página local](http://127.0.0.1:8000/). En **Servicios** debe aparecer **Revisión de computadora**. Entra con tu administrador para agregar empleados o servicios. Para probar como cliente, crea una cuenta desde la portada y completa **Mi ficha**. Para detener el servidor de PHP, pulsa Ctrl+C.

En otro sistema operativo, configura las mismas variables `DB_USUARIO` y `DB_CLAVE` en tu terminal antes de ejecutar los comandos PHP. Si tu base usa otro servidor, puerto o nombre, configura también `DB_HOST`, `DB_PORT` o `DB_NOMBRE`. Los valores predeterminados son `127.0.0.1`, `3306` y `gestion_servicios`.

El esquema crea las tablas y un servicio de ejemplo. Cada instalación crea sus propias cuentas. Python se usa para las pruebas de reportes y es opcional para ejecutar la aplicación.
