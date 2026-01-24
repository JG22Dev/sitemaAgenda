# 📚 Sistema de Agenda Escolar Digital

Plataforma web para la gestión académica institucional. Este sistema moderniza la antigua "agenda de papel", permitiendo a docentes y directivos administrar cursos, alumnos y calificaciones de manera eficiente, segura y centralizada.

## 🚀 Características Principales

### 👨‍🏫 Panel Docente
* **Gestión de Cursos:** Creación de materias con detección automática de **superposición de horarios** (evita agendar dos clases al mismo tiempo).
* **Inscripción Inteligente:**
    * Búsqueda automática de alumnos por DNI (autocompletado).
    * Control estricto de **cupos** por aula.
* **Gestión de Calificaciones:**
    * Carga de notas por instancia (Parciales, TPs, Recuperatorios).
    * Cálculo automático de la **Condición Final** (Aprobado/Desaprobado).
* **Reportes:** Generación de planillas de notas listas para imprimir (formato A4 Horizontal).

### 👮‍♂️ Panel Administrador
* **CRUD de Docentes:** Alta, baja y modificación de profesores.
* **Gestión Global:** Visión general de todos los cursos y alumnos de la institución.
* **Limpieza de Datos:** Eliminación en cascada de alumnos (borra historial, notas e inscripciones automáticamente).

## 🛠️ Tecnologías Utilizadas

* **Lenguaje:** PHP 8 (Nativo, sin frameworks).
* **Base de Datos:** MySQL / MariaDB (Uso de PDO para seguridad).
* **Frontend:** HTML5, CSS3, Bootstrap 5.
* **JS:** JavaScript Vanilla + SweetAlert2 (para alertas interactivas).
* **Impresión:** CSS Media Queries para reportes PDF nativos.

## 📦 Instalación y Despliegue

Sigue estos pasos para correr el proyecto en tu entorno local (XAMPP, WAMP) o servidor:

1.  **Clonar el repositorio:**
    ```bash
    git clone [https://github.com/TU_USUARIO/sistema-agenda-escolar.git](https://github.com/TU_USUARIO/sistema-agenda-escolar.git)
    ```

2.  **Base de Datos:**
    * Abre phpMyAdmin.
    * Crea una base de datos llamada `sistema-agenda`.
    * Importa el archivo `sistemaAgenda.sql` que se encuentra en la raíz del proyecto.

3.  **Configuración:**
    * Ve a la carpeta `config/`.
    * Edita el archivo `db.php` con tus credenciales:
    ```php
    $host = 'localhost';
    $dbname = 'sistema-agenda';
    $username = 'root'; // Tu usuario
    $password = ''; // Tu contraseña
    ```

4.  **Acceso:**
    * Abre tu navegador y ve a `http://localhost/sistemaAgenda`.

## 🔑 Credenciales de Prueba

El sistema viene con usuarios pre-cargados para testing:

| Rol | Email | Contraseña |
| :--- | :--- | :--- |
| **Administrador** | `admin@escuela.com` | `admin123` |
| **Docente Demo** | `docente@escuela.com` | `docente123` |

*(Nota: Se recomienda cambiar las contraseñas en entorno de producción).*

## 📸 Capturas de Pantalla



* *Login con fondo atenuado.*
* *Planilla de Notas.*
* *Detección de conflictos de horario.*

## 📄 Licencia

Este proyecto es de uso académico y educativo.

---
Desarrollado por **[JG22DEV]** and **[HERNO]**. 
