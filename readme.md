# 📚 Sistema de Asistencias - Campo Rosso

Sistema web integral de gestión de asistencias escolar con escaneo de códigos QR. Desarrollado para la institución educativa Campo Rosso.

## ✨ Características

- ✅ **Panel de Docente**: Gestión completa de estudiantes y asistencias
- ✅ **Panel de Estudiante**: Visualización de historial y estadísticas personales
- ✅ **Escaneo QR**: Registro automático de asistencias mediante códigos QR
- ✅ **Generación de Códigos QR**: Crear y descargar códigos únicos por estudiante
- ✅ **Reportes Detallados**: Consultas por fecha, historial completo y estadísticas
- ✅ **Estadísticas Semanales**: Análisis de asistencias de los últimos 7 días
- ✅ **Exportación a Excel**: Descargar reportes en formato XLS
- ✅ **Gestión de Fotos**: Subir y almacenar fotos de perfil de estudiantes
- ✅ **Autenticación Segura**: Sistema de login para docentes y estudiantes
- ✅ **Interfaz Responsiva**: Funciona en dispositivos de escritorio, tablet y móvil

## 🛠️ Requisitos Previos

- **PHP** 7.4 o superior
- **MySQL** 5.7+ o **MariaDB** 10.4+
- **Servidor Web** (Apache, Nginx, etc.)
- **Navegador** moderno (Chrome, Firefox, Safari, Edge)
- **Git** (para clonar el repositorio)

## 📦 Instalación

### Paso 1: Clonar el repositorio

```bash
git clone https://github.com/TuUsuario/sistema-asistencias-campo-rosso.git
cd sistema-asistencias-campo-rosso
```

### Paso 2: Configurar la base de datos

1. Abre phpMyAdmin o tu gestor de MySQL
2. Crea una nueva base de datos llamada `asistencias_campo_rosso`
3. Importa el archivo `asistencias_campo_rosso.sql`:
   - En phpMyAdmin: Selecciona la BD → Importar → Elige el archivo
   - O ejecuta: `mysql -u root -p asistencias_campo_rosso < asistencias_campo_rosso.sql`

### Paso 3: Configurar el archivo config.php

1. Abre `config.php` en un editor de texto
2. Reemplaza los valores según tu configuración:

```php
define('DB_SERVER', 'localhost');      // Tu servidor MySQL
define('DB_USERNAME', 'root');         // Tu usuario MySQL
define('DB_PASSWORD', '');             // Tu contraseña MySQL
define('DB_DATABASE', 'asistencias_campo_rosso');
```

### Paso 4: Crear carpeta de fotos

Asegúrate de que existe la carpeta `fotos/` en la raíz del proyecto:

```bash
mkdir fotos
chmod 755 fotos
```

### Paso 5: Acceder al sistema

Abre tu navegador y ve a:
```
http://localhost/sistema-asistencias-campo-rosso
```

## 👥 Usuarios de Prueba

| Rol | Usuario | Contraseña |
|-----|---------|-----------|
| Docente | `admin` | `admin123` |
| Estudiante | `estudiante1` | `pass123` |
| Estudiante | `estudiante2` | `pass123` |

## 📁 Estructura del Proyecto

```
sistema-asistencias-campo-rosso/
├── index.php                    # Página de login
├── admin.php                    # Panel del docente
├── estudiante.php               # Panel del estudiante
├── config.php                   # Configuración de BD
├── procesar.php                 # Procesamiento de operaciones CRUD
├── registrar_asistencia.php     # Escaneo QR
├── generar_qr.php               # Generación de códigos QR
├── reportes.php                 # Sistema de reportes
├── exportar_excel.php           # Exportación a Excel
├── logout.php                   # Cerrar sesión
├── asistencias_campo_rosso.sql  # Dump de base de datos
├── css/
│   └── style.css                # Estilos personalizados
├── fotos/                       # Fotos de estudiantes
│   ├── default.jpg
│   └── [fotos de estudiantes]
└── README.md                    # Este archivo
```

## 🎯 Guía de Uso

### Para Docentes

1. **Iniciar sesión** con usuario: `admin` y contraseña: `admin123`
2. **Panel Principal**:
   - Ver estadísticas del día
   - Agregar nuevos estudiantes
   - Ver lista completa de estudiantes activos
   - Marcar asistencias manualmente

3. **Escanear QR**:
   - Ir a "Escanear QR"
   - Permitir acceso a la cámara
   - Escanear el código QR del estudiante
   - El sistema registrará automáticamente la asistencia

4. **Ver Reportes**:
   - Seleccionar una fecha para ver asistencias de ese día
   - Ver estudiantes sin asistencia hoy
   - Consultar estadísticas de los últimos 7 días
   - Exportar datos a Excel

### Para Estudiantes

1. **Iniciar sesión** con tu usuario personal
2. **Mi Panel**:
   - Ver tu foto de perfil
   - Consultar tu código QR personal
   - Ver historial de asistencias
   - Revisar tu porcentaje de asistencia
   - Ver estadísticas (asistencias, faltas, retrasos, licencias)

## 📊 Funcionalidades Principales

### Gestión de Estudiantes
- Agregar estudiantes con todos sus datos
- Editar información de estudiantes
- Cambiar foto de perfil
- Generar código QR único
- Eliminar estudiantes

### Registro de Asistencias
- Escaneo automático mediante QR
- Ingreso manual de asistencias
- Tipos de estado: Asistencia (A), Falta (F), Retraso (R), Licencia (L)
- Marca automática de faltas del día

### Reportes y Estadísticas
- Reportes por fecha específica
- Historial completo de asistencias
- Estudiantes sin asistencia registrada
- Estadísticas semanales detalladas
- Cálculo de porcentaje de asistencia
- Exportación a Excel

## 🔐 Seguridad

- Sistema de autenticación con sesiones
- Validación de datos en entrada
- Consultas preparadas (prepared statements)
- Control de acceso por rol (docente/estudiante)
- Protección de archivos y directorios

## 🐛 Solución de Problemas

### "Error de conexión a la base de datos"
- Verifica que MySQL está ejecutándose
- Comprueba las credenciales en `config.php`
- Asegúrate que la base de datos existe

### "No se puede acceder a la cámara para escanear QR"
- Permite permisos de cámara en tu navegador
- Usa HTTPS o localhost (algunos navegadores lo requieren)
- Comprueba que tienes una cámara disponible

### "Las fotos no se suben"
- Verifica que la carpeta `fotos/` existe y tiene permisos de escritura
- Comprueba el tamaño del archivo (máximo 2MB)
- Usa formatos: JPG, PNG, GIF

### "Error al exportar a Excel"
- Verifica que hay registros de asistencias
- Intenta con una fecha que tenga datos
- Comprueba permisos de descarga del navegador

## 📧 Soporte

Para reportar errores o sugerencias, abre un issue en el repositorio de GitHub.

## 📄 Licencia

Este proyecto está disponible bajo licencia MIT. Puedes usarlo, modificarlo y distribuirlo libremente.

## 👨‍💻 Autor

Desarrollado para **Instituto Campo Rosso**

---

**Versión:** 1.0.0  
**Última actualización:** 2025