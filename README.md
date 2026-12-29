<div align="center">

<img src="docs/readme/banner.svg" alt="Zero Glitch — Biblioteca comunitaria de guías de videojuegos" width="100%">

<br><br>

<a href="#"><img src="https://img.shields.io/badge/Zero%20Glitch-Biblioteca%20de%20gu%C3%ADas-f07828?style=for-the-badge&labelColor=17191f" alt="Zero Glitch — Biblioteca de guías"></a>

<br><br>

<img src="https://img.shields.io/badge/PHP-22252d?style=flat-square&logo=php&logoColor=f07828" alt="PHP">
<img src="https://img.shields.io/badge/MySQL-22252d?style=flat-square&logo=mysql&logoColor=f07828" alt="MySQL">
<img src="https://img.shields.io/badge/HTML5-22252d?style=flat-square&logo=html5&logoColor=f07828" alt="HTML5">
<img src="https://img.shields.io/badge/CSS3-22252d?style=flat-square&logo=css&logoColor=f07828" alt="CSS3">
<img src="https://img.shields.io/badge/JavaScript-22252d?style=flat-square&logo=javascript&logoColor=f07828" alt="JavaScript">

<br><br>

**Zero Glitch** es un sitio de guías de videojuegos hecho en PHP y MySQL.<br>
Busca un juego, un jefe o un logro y llega directo a la guía, con mapas, imágenes y video.

<br>

<sub>Una biblioteca creada para encontrar respuestas, compartir experiencia y ayudar a otros jugadores a avanzar.</sub>

</div>

<br>

<p align="center">
  <img src="docs/readme/vitrina.webp" alt="Zero Glitch en escritorio y en teléfono: biblioteca de guías de videojuegos" width="100%">
</p>

<img src="docs/readme/divider.svg" alt="" width="100%">

## ✦ Una guía. Una comunidad. Cero vueltas.

Zero Glitch reúne guías de videojuegos en un mismo sitio para que encontrar la información que necesitas sea más sencillo. Busca por título, juego, categoría, etiqueta o autor; explora perfiles y consulta guías con mapas, imágenes y video.

La plataforma también permite que la comunidad participe en la creación de contenido: los usuarios pueden escribir sus propias guías y enviarlas a revisión antes de publicarlas.

## ✨ Lo que lo hace especial

<table>
<tr>
<td width="50%" valign="top">

### 🔎 Búsqueda directa

Busca por **título, juego, categoría, etiqueta o autor**. También puedes encontrar usuarios y explorar sus perfiles para descubrir más contenido.

</td>
<td width="50%" valign="top">

### ✍️ Guías de la comunidad

Cualquier usuario puede escribir una guía y compartir sus conocimientos. Antes de aparecer públicamente, la guía pasa por la aprobación de un administrador.

</td>
</tr>
<tr>
<td width="50%" valign="top">

### ⭐ Favoritos y reacciones

Guarda las guías que quieras consultar después, indica si te resultaron útiles y sigue a otros autores para estar al tanto de su contenido.

</td>
<td width="50%" valign="top">

### 🛡️ Panel de administración

Un espacio central para gestionar juegos, revisar guías, atender sugerencias y solicitudes de soporte, y administrar contraseñas temporales.

</td>
</tr>
</table>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🧭 Qué puedes hacer en Zero Glitch

La plataforma organiza sus funciones según el tipo de acceso. Cada nivel tiene herramientas pensadas para su papel dentro de la comunidad.

| Perfil | Funciones disponibles |
| :--- | :--- |
| **Visitante** | Leer guías, buscar, consultar juegos y perfiles, y escribir a soporte |
| **Usuario** | Crear guías, proponer juegos, guardar favoritos, reaccionar, seguir autores y editar su perfil |
| **Administrador** | Aprobar o rechazar guías, gestionar juegos y sugerencias, y atender soporte |

<br>

<p align="center">
  <img src="docs/readme/juegos.webp" alt="Catálogo de juegos de Zero Glitch" width="49%">
  <img src="docs/readme/guia.webp" alt="Página de lectura de una guía en Zero Glitch" width="49%">
</p>

<p align="center">
  <sub>Explora el catálogo, entra a un juego y consulta guías de la comunidad desde una experiencia unificada.</sub>
</p>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 📚 Del juego a la solución

Zero Glitch está pensado para que puedas ir desde una búsqueda general hasta el detalle que necesitas:

<details>
<summary><b>🔎 Buscar y descubrir</b></summary>

<br>

- Buscar por título, juego, categoría, etiqueta o autor.
- Encontrar usuarios y consultar sus perfiles.
- Explorar juegos y acceder a las guías asociadas.
- Consultar guías con mapas, imágenes y video.

</details>

<details>
<summary><b>✍️ Crear y compartir guías</b></summary>

<br>

- Cualquier usuario puede escribir una guía.
- Las guías enviadas pasan por revisión administrativa.
- El administrador puede aprobarlas o rechazarlas antes de su publicación.

</details>

<details>
<summary><b>⭐ Organizar tu contenido</b></summary>

<br>

- Guardar guías en favoritos para volver a ellas.
- Reaccionar a las guías e indicar si fueron útiles.
- Seguir a otros autores.
- Editar tu perfil.

</details>

<details>
<summary><b>🛡️ Administrar la comunidad</b></summary>

<br>

Desde el panel de administración es posible:

- Gestionar juegos.
- Aprobar o rechazar guías.
- Gestionar sugerencias.
- Atender solicitudes de soporte.
- Administrar contraseñas temporales.

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🔐 Seguridad

Zero Glitch incorpora medidas para proteger las cuentas, los formularios y el contenido que se publica en el sitio.

| Medida | Implementación |
| :--- | :--- |
| **Contraseñas** | Cifradas mediante `password_hash` |
| **Consultas a la base de datos** | Consultas preparadas con PDO |
| **Formularios y acciones** | Protección CSRF |
| **Contenido de las guías** | Filtrado antes de mostrarse |
| **Enlaces externos** | Solo se admiten esquemas `http` y `https` |
| **Fotos de perfil** | Validación para comprobar que sean imágenes reales |

<details>
<summary><b>🧩 ¿Por qué estas medidas importan?</b></summary>

<br>

- `password_hash` permite almacenar contraseñas de forma segura sin conservarlas en texto plano.
- Las consultas preparadas con PDO ayudan a evitar que los datos enviados por el usuario se interpreten como parte de una consulta SQL.
- La protección CSRF ayuda a impedir que formularios o acciones autenticadas sean ejecutados mediante solicitudes no autorizadas desde otros sitios.
- El filtrado del contenido y la validación de enlaces e imágenes reducen el riesgo de introducir contenido no permitido o recursos maliciosos.

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🚀 Empezar

Zero Glitch está preparado para ejecutarse localmente en Windows mediante XAMPP y su menú de automatización.

<table>
<tr>
<td width="50%" valign="top">

### 💻 En Windows

1. Instala [XAMPP](https://www.apachefriends.org) con PHP 8 o superior.
2. Abre `ZeroGlitch.bat`.
3. Selecciona la opción **3** para la primera configuración.
4. Selecciona la opción **5** para configurar el administrador.
5. Selecciona la opción **1** para encender el entorno.

</td>
<td width="50%" valign="top">

### 💾 Guardar y sincronizar cambios

1. Usa la opción **4** para respaldar la base de datos en `database.sql`.
2. Usa la opción **6** para subir todo a GitHub.
3. Usa la opción **7** para bajar los cambios en otra computadora.

</td>
</tr>
</table>

> [!IMPORTANT]
> Mantén el repositorio **privado**. El archivo `database.sql` contiene correos y contraseñas cifradas.

<details>
<summary><b>🧰 Menú de ZeroGlitch.bat</b></summary>

<br>

| Opción | Acción |
| :---: | :--- |
| **1** | Encender el entorno |
| **3** | Primera configuración |
| **4** | Respaldar la base de datos en `database.sql` |
| **5** | Configurar administrador |
| **6** | Subir los cambios a GitHub |
| **7** | Descargar cambios en otra computadora |

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🛠️ Desarrollo

Zero Glitch está construido con PHP y MySQL, acompañado de HTML, CSS y JavaScript para la interfaz y las interacciones del sitio.

<details>
<summary><b>📂 Estructura del proyecto</b></summary>

<br>

```text
Zero Glitch/
├── *.php              # Páginas del sitio
├── admin/             # Panel de administración
├── includes/          # Cabecera, pie y seguridad
├── config/            # Conexión a MySQL
├── assets/            # CSS, JavaScript e imágenes
├── herramientas/      # Crear o recuperar administrador
├── database.sql       # Base de datos
└── ZeroGlitch.bat     # Menú para Windows
```

</details>

<details>
<summary><b>⚙️ Configurar la conexión a MySQL</b></summary>

<br>

Si tu instalación de MySQL tiene contraseña o estás usando un hosting:

1. Busca `config/db.local.ejemplo.php`.
2. Copia el archivo como `config/db.local.php`.
3. Ajusta los datos de conexión de acuerdo con tu entorno.

El archivo `db.local.php` debe contener la configuración local de conexión y no debe compartirse si incluye credenciales.

</details>

<details>
<summary><b>🧑‍💻 Tecnologías</b></summary>

<br>

| Tecnología | Función |
| :--- | :--- |
| **PHP** | Lógica del sitio y procesamiento del servidor |
| **MySQL** | Almacenamiento de usuarios, juegos y contenido |
| **HTML5** | Estructura de las páginas |
| **CSS3** | Presentación visual y diseño adaptable |
| **JavaScript** | Interacciones del lado del navegador |

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🎨 Identidad visual

Zero Glitch utiliza una paleta oscura con acentos naranja para dar protagonismo a las acciones, los títulos y los detalles de la interfaz.

<table>
<tr>
<td width="50%" valign="middle">

### Carbón

<p><img src="https://dummyimage.com/640x100/17191f/17191f.png" alt="Muestra de color carbón #17191F" width="100%"></p>

`#17191F`

Fondo principal.

</td>
<td width="50%" valign="middle">

### Grafito

<p><img src="https://dummyimage.com/640x100/22252d/22252d.png" alt="Muestra de color grafito #22252D" width="100%"></p>

`#22252D`

Tarjetas y superficies.

</td>
</tr>
<tr>
<td width="50%" valign="middle">

### Naranja

<p><img src="https://dummyimage.com/640x100/f07828/f07828.png" alt="Muestra de naranja #F07828" width="100%"></p>

`#F07828`

Acciones principales.

</td>
<td width="50%" valign="middle">

### Naranja claro

<p><img src="https://dummyimage.com/640x100/ffad62/ffad62.png" alt="Muestra de naranja claro #FFAD62" width="100%"></p>

`#FFAD62`

Títulos y detalles.

</td>
</tr>
</table>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 📜 Créditos y propósito

Zero Glitch es un espacio para encontrar, crear y compartir guías de videojuegos. Su contenido crece con las contribuciones de la comunidad y con la revisión de quienes mantienen la plataforma.

Las guías pertenecen a sus respectivos autores. El sitio busca reunirlas y facilitar su consulta, dando espacio a la comunidad y a sus creadores.

<br>

<div align="center">

<img src="docs/readme/banner.svg" alt="Zero Glitch" width="75%">

<br><br>

**Zero Glitch** · la guía exacta, sin perder tiempo.

<sub>Encuentra el camino. Comparte lo que aprendiste. Ayuda a alguien más a avanzar.</sub>

</div>
