<div align="center">

<img src="docs/readme/banner.svg" alt="Zero Glitch, guías de videojuegos" width="100%">

<br><br>

<img src="https://img.shields.io/badge/PHP-22252d?style=flat-square&logo=php&logoColor=f07828" alt="PHP">
<img src="https://img.shields.io/badge/MySQL-22252d?style=flat-square&logo=mysql&logoColor=f07828" alt="MySQL">
<img src="https://img.shields.io/badge/HTML5-22252d?style=flat-square&logo=html5&logoColor=f07828" alt="HTML5">
<img src="https://img.shields.io/badge/CSS3-22252d?style=flat-square&logo=css&logoColor=f07828" alt="CSS3">
<img src="https://img.shields.io/badge/JavaScript-22252d?style=flat-square&logo=javascript&logoColor=f07828" alt="JavaScript">

<br><br>

**Zero Glitch** es un sitio de guías de videojuegos hecho en PHP y MySQL.<br>
Busca un juego, un jefe o un logro y llega directo a la guía, con mapas, imágenes y video.

</div>

<br>

<p align="center">
  <img src="docs/readme/vitrina.webp" alt="Zero Glitch en escritorio y en teléfono" width="100%">
</p>

<img src="docs/readme/divider.svg" alt="" width="100%">

## ✨ Lo que lo hace especial

<table>
<tr>
<td width="50%" valign="top">

### 🔎 Búsqueda directa
Por título, juego, categoría, etiqueta o autor, y también encuentra usuarios.

</td>
<td width="50%" valign="top">

### ✍️ Guías de la comunidad
Cualquier usuario puede escribir una guía; se publica cuando un administrador la aprueba.

</td>
</tr>
<tr>
<td width="50%" valign="top">

### ⭐ Favoritos y reacciones
Guarda guías, marca si te sirvieron y sigue a otros autores.

</td>
<td width="50%" valign="top">

### 🛡️ Panel de administración
Juegos, guías, sugerencias, soporte y contraseñas temporales.

</td>
</tr>
</table>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🧭 Qué puedes hacer

| Quién | Puede |
| :--- | :--- |
| **Visitante** | Leer guías, filtrar por juego, categoría y dificultad, buscar, ver juegos y perfiles, escribir a soporte |
| **Usuario** | Crear y editar guías con editor visual, importar de Steam, comentar, guardar su progreso, recibir avisos, proponer juegos, guardar favoritos, reaccionar y seguir |
| **Administrador** | Aprobar o rechazar guías, moderar comentarios, agregar juegos desde Steam, gestionar sugerencias y atender soporte |

<p align="center">
  <img src="docs/readme/juegos.webp" alt="Catálogo de juegos" width="49%">
  <img src="docs/readme/guia.webp" alt="Vista de una guía" width="49%">
</p>

<details>
<summary><b>🔐 Seguridad</b></summary>

<br>

- Contraseñas cifradas con `password_hash` y consultas preparadas con PDO.
- Protección CSRF en formularios y acciones.
- El contenido de las guías se filtra antes de mostrarse y los enlaces solo admiten `http` y `https`.
- Las fotos de perfil se validan como imágenes reales.

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🚀 Empezar

<table>
<tr>
<td width="50%" valign="top">

### 💻 En Windows
1. Instala [XAMPP](https://www.apachefriends.org) con PHP 8 o superior.
2. Abre `ZeroGlitch.bat`.
3. Opción **3** (primera vez), **5** (administrador) y **1** (encender).
4. La página queda en `http://127.0.0.1:8010`.

</td>
<td width="50%" valign="top">

### 💾 Guardar cambios
1. Opción **4**: respalda la base en `database.sql`.
2. Opción **6**: sube todo a GitHub.
3. Opción **7**: baja los cambios en otra computadora.

</td>
</tr>
</table>

> [!IMPORTANT]
> Mantén el repositorio **privado**: `database.sql` contiene correos y contraseñas cifradas.

<details>
<summary><b>🛠️ Desarrollo</b></summary>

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

Si tu MySQL tiene contraseña o usas un hosting, copia `config/db.local.ejemplo.php` como `config/db.local.php`.

</details>

<img src="docs/readme/divider.svg" alt="" width="100%">

## 🎨 Identidad visual

| Color | Uso |
| :--- | :--- |
| `#17191F` carbón | Fondo |
| `#22252D` grafito | Tarjetas |
| `#F07828` naranja | Acciones principales |
| `#FFAD62` naranja claro | Títulos y detalles |

<br>

<div align="center">

**Zero Glitch** · la guía exacta, sin perder tiempo.

</div>
