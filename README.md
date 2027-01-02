<div align="center">

<img src="assets/img/logo-zero-glitch.png" alt="Logo de Zero Glitch" width="210">

<br>

<img src="docs/readme/banner.svg" alt="Zero Glitch — Game Discovery System" width="100%">

<br>

<p><strong>NO TE QUEDES ATASCADO. ENCUENTRA EL CAMINO.</strong></p>
<p>Un lugar para descubrir soluciones, compartir conocimiento y seguir avanzando en tus videojuegos favoritos.</p>

<img src="https://img.shields.io/badge/PHP-17191F?style=for-the-badge&logo=php&logoColor=FFAD62" alt="PHP">
<img src="https://img.shields.io/badge/MySQL-17191F?style=for-the-badge&logo=mysql&logoColor=FFAD62" alt="MySQL">
<img src="https://img.shields.io/badge/HTML5-17191F?style=for-the-badge&logo=html5&logoColor=FFAD62" alt="HTML5">
<img src="https://img.shields.io/badge/CSS3-17191F?style=for-the-badge&logo=css3&logoColor=FFAD62" alt="CSS3">
<img src="https://img.shields.io/badge/JavaScript-17191F?style=for-the-badge&logo=javascript&logoColor=FFAD62" alt="JavaScript">

<br><br>

<a href="#-el-sistema">EL SISTEMA</a> ·
<a href="#-exploración">EXPLORACIÓN</a> ·
<a href="#-funcionalidades">FUNCIONALIDADES</a> ·
<a href="#-instalación">INSTALACIÓN</a> ·
<a href="#-estructura">ESTRUCTURA</a>

</div>

<br>

<img src="docs/readme/vitrina.webp" alt="Zero Glitch en escritorio y móvil" width="100%">

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 01 / EL SISTEMA

**Zero Glitch** es una plataforma web de guías de videojuegos desarrollada con PHP y MySQL. Está pensada para que encontrar una respuesta no se convierta en otra misión: busca un juego, un jefe, un objeto, una ubicación o una estrategia y llega a contenido organizado por la comunidad.

No se trata solamente de leer tutoriales. Zero Glitch reúne herramientas para descubrir juegos, consultar guías, registrar avances y conectar con otros jugadores que comparten lo que han aprendido.

<div align="center">

### LA GUÍA EXACTA, SIN PERDER TIEMPO.

</div>

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 02 / EXPLORACIÓN

<table>
<tr>
<td width="50%" valign="top">
<img src="docs/readme/juegos.webp" alt="Catálogo de videojuegos" width="100%">
<h3>01 — GAME DATABASE</h3>
**Catálogo de videojuegos**

Explora los títulos disponibles y entra a su espacio para encontrar guías relacionadas. Cada juego reúne su información y el contenido publicado por la comunidad.
</td>
<td width="50%" valign="top">
<img src="docs/readme/guia.webp" alt="Detalle de una guía de Zero Glitch" width="100%">
<h3>02 — KNOWLEDGE FILES</h3>
**Guías para cada objetivo**

Consulta contenido organizado por categoría, tipo, dificultad y etiquetas. Las guías pueden incorporar imágenes, enlaces y vídeos para explicar mejor cada paso.
</td>
</tr>
</table>

### SEARCH / BÚSQUEDA QUE VA AL PUNTO

La búsqueda permite localizar guías y usuarios a partir de palabras clave. Puedes buscar por título, juego, categoría, etiquetas, autor y términos relacionados con el contenido.

- Encuentra guías aprobadas.
- Busca juegos y contenido específico.
- Localiza perfiles de la comunidad.
- Filtra guías por juego, categoría y dificultad desde el catálogo.

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 03 / FUNCIONALIDADES

Zero Glitch combina consulta de contenido, participación de la comunidad y herramientas de administración.

<table>
<tr>
<td width="50%" valign="top">

### PLAYER MODE / EXPLORAR

- Consultar guías publicadas.
- Explorar el catálogo de juegos.
- Buscar guías y perfiles.
- Filtrar por categoría y dificultad.
- Consultar perfiles de autores.
- Enviar mensajes a soporte.
- Cambiar entre tema oscuro y claro.

</td>
<td width="50%" valign="top">

### COMMUNITY MODE / PARTICIPAR

- Crear y editar guías con editor visual.
- Importar guías públicas desde Steam.
- Guardar guías en favoritos.
- Reaccionar a las guías.
- Comentar y participar en conversaciones.
- Seguir a otros autores.
- Consultar notificaciones.
- Guardar el progreso de lectura de guías.
- Proponer nuevos videojuegos.
- Administrar su perfil y sus publicaciones.

</td>
</tr>
<tr>
<td colspan="2" valign="top">

### CONTROL ROOM / ADMINISTRACIÓN

- Aprobar, rechazar, editar y eliminar guías.
- Administrar el catálogo de videojuegos.
- Incorporar juegos mediante la integración con Steam.
- Revisar propuestas de nuevos juegos.
- Moderar comentarios.
- Atender mensajes de soporte.
- Gestionar el acceso administrativo y el restablecimiento de contraseñas.

</td>
</tr>
</table>

### PLAYER FLOW / RECORRIDO

```text
  DISCOVER             SEARCH                PLAY
      │                  │                    │
      ▼                  ▼                    ▼
  Elegir juego ──► Encontrar una guía ──► Guardar / reaccionar
      │                  │                    │
      ▼                  ▼                    ▼
  Buscar tema       Seguir los pasos       Compartir conocimiento
                         │
                         ▼
                  Registrar progreso
```

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 04 / MODERACIÓN Y COMUNIDAD

Las guías creadas por usuarios pasan por un proceso de revisión antes de aparecer públicamente. Esto permite que los administradores comprueben las publicaciones y mantengan el contenido organizado.

1. Un usuario redacta y envía una guía.
2. La publicación queda pendiente de revisión.
3. Un administrador la aprueba o la rechaza.
4. Cuando se aprueba, la guía queda disponible para la comunidad y se generan las notificaciones correspondientes.

Los jugadores también pueden proponer juegos que todavía no aparecen en el catálogo. Las propuestas quedan pendientes para que el equipo administrador las revise.

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 05 / STACK TECNOLÓGICO

| Tecnología | Implementación |
| :--- | :--- |
| **PHP** | Lógica del servidor, sesiones, operaciones y páginas dinámicas. |
| **MySQL** | Almacenamiento de usuarios, juegos, guías, comentarios y demás información. |
| **PDO** | Conexión con la base de datos y ejecución de consultas preparadas. |
| **HTML5** | Estructura y contenido de la interfaz. |
| **CSS3** | Diseño adaptable, componentes, temas y sistema visual. |
| **JavaScript** | Interacciones de interfaz y funciones dinámicas del sitio. |
| **Steam Community** | Importación de guías públicas y apoyo para incorporar juegos. |

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 06 / INSTALACIÓN

Zero Glitch incluye un menú para Windows que facilita las tareas habituales de desarrollo y ejecución local.

### REQUISITOS

- Windows.
- [XAMPP](https://www.apachefriends.org/) con PHP 8 o superior.
- MySQL incluido con XAMPP.
- Git, si deseas sincronizar el proyecto con GitHub.

### DEPLOY LOCAL

**01.** Instala XAMPP y comprueba que la carpeta de instalación coincida con la ruta configurada en `ZeroGlitch.bat` (por defecto, `C:\xampp`).

**02.** Coloca el proyecto en una carpeta de trabajo y abre `ZeroGlitch.bat`.

**03.** En el menú, ejecuta las opciones en este orden:

| Opción | Acción |
| :---: | :--- |
| **3** | Cargar la base de datos por primera vez desde `database.sql`. |
| **5** | Crear o recuperar el acceso de administrador. |
| **1** | Encender el sitio e iniciar el servidor local. |

**04.** Abre el sitio en:

<div align="center">

<a href="http://127.0.0.1:8010"><strong>http://127.0.0.1:8010</strong></a>

</div>

### TOOLKIT / MENÚ DE HERRAMIENTAS

| Opción | Función |
| :---: | :--- |
| **1** | Encender la página. |
| **2** | Apagar la página y MySQL. |
| **3** | Cargar la base de datos. |
| **4** | Respaldar la base de datos en `database.sql`. |
| **5** | Crear o recuperar administrador. |
| **6** | Guardar cambios en GitHub. |
| **7** | Bajar cambios de GitHub. |
| **0** | Salir. |

### CONFIGURACIÓN DE BASE DE DATOS

La configuración predeterminada está preparada para XAMPP local:

- Host: `127.0.0.1`
- Puerto: `3306`
- Base de datos: `zero_glitch`
- Usuario: `root`
- Contraseña: vacía (configuración habitual de XAMPP local).

Para usar otra configuración, copia `config/db.local.ejemplo.php` como `config/db.local.php` y ajusta sus valores. El archivo local está pensado para mantener las credenciales fuera del repositorio.

> [!CAUTION]
> **No publiques una copia de la base de datos con información real.** El archivo `database.sql` puede contener datos de cuentas, incluidos correos y hashes de contraseñas. Mantén el repositorio privado mientras ese respaldo contenga información de usuarios y no compartas credenciales.

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 07 / ESTRUCTURA

Una vista general de la organización del código:

```text
ZeroGlitch/
├── admin/              # Panel y herramientas de administración
├── assets/
│   ├── css/            # Estilos y temas visuales
│   ├── img/            # Logotipos, portadas y recursos gráficos
│   └── js/             # JavaScript del sitio
├── config/             # Conexión y configuración de base de datos
├── docs/
│   └── readme/         # Banner, separadores y capturas del README
├── herramientas/       # Utilidades de administración
├── includes/           # Seguridad, sesiones, Steam y componentes comunes
├── *.php               # Páginas y funcionalidades principales
├── database.sql        # Respaldo de la base de datos
└── ZeroGlitch.bat      # Menú de ejecución y mantenimiento en Windows
```

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 08 / SEGURIDAD

El proyecto incorpora medidas para proteger las cuentas y controlar el contenido que se publica:

- Contraseñas almacenadas mediante `password_hash`.
- Consultas preparadas con PDO para las operaciones con la base de datos.
- Protección CSRF en formularios y acciones sensibles.
- Validación y filtrado del contenido de las guías antes de mostrarlo.
- Restricción de enlaces de contenido a protocolos `http` y `https`.
- Validación de imágenes de perfil.
- Control de sesiones y comprobación de permisos para las funciones administrativas.
- Configuración local de base de datos separada del archivo de ejemplo.

Estas medidas forman parte de la implementación actual; no sustituyen una auditoría de seguridad ni garantizan por sí solas que una instalación esté libre de vulnerabilidades.

<img src="docs/readme/divider.svg" width="100%" alt="">

## ◈ 09 / VISUAL IDENTITY

La interfaz de Zero Glitch utiliza una paleta oscura de carbón y grafito, con naranja como color principal de interacción. También incluye un tema claro alternativo.

| Muestra | Token | Color | Aplicación |
| :---: | :--- | :---: | :--- |
| <img src="https://placehold.co/28x28/17191F/17191F.png" alt="Carbón"> | Fondo principal | `#17191F` | Fondo general |
| <img src="https://placehold.co/28x28/22252D/22252D.png" alt="Grafito"> | Tarjetas | `#22252D` | Paneles y superficies |
| <img src="https://placehold.co/28x28/292D36/292D36.png" alt="Grafito suave"> | Superficie suave | `#292D36` | Elementos secundarios |
| <img src="https://placehold.co/28x28/F07828/F07828.png" alt="Naranja"> | Primario | `#F07828` | Acciones y acentos |
| <img src="https://placehold.co/28x28/FFAD62/FFAD62.png" alt="Naranja claro"> | Primario hover | `#FFAD62` | Estados destacados |
| <img src="https://placehold.co/28x28/F4F1EA/F4F1EA.png" alt="Marfil"> | Texto principal | `#F4F1EA` | Lectura |
| <img src="https://placehold.co/28x28/ADB3BF/ADB3BF.png" alt="Gris"> | Texto secundario | `#ADB3BF` | Metadatos y descripciones |

<img src="docs/readme/divider.svg" width="100%" alt="">

<div align="center">

<img src="assets/img/logo-zero-glitch.png" alt="Zero Glitch" width="150">

### CADA JUEGO TIENE UN CAMINO. ENCUENTRA EL TUYO.

**ZERO GLITCH**

*La guía exacta, sin perder tiempo.*

<sub>Hecho para jugadores que buscan respuestas y para quienes disfrutan compartiendo lo que saben.</sub>

<br><br>

<a href="#-el-sistema">VOLVER AL INICIO ↑</a>

</div>
