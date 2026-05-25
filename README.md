# INF781 · PRÁCTICA 4 · CAPTCHA Alternativo UATF
## Seguridad de Software — Ingeniería Informática

Este proyecto implementa un mecanismo CAPTCHA alternativo dentro de una aplicación **Laravel 13** con base de datos **PostgreSQL** y autenticación **Laravel Breeze + Blade**. 

El mecanismo seleccionado es la **Opción E: Honeypot Avanzado + Análisis de Tiempo (Time-trap)**, una solución local, libre de dependencias de terceros, que ofrece una excelente privacidad para los usuarios y protección robusta contra bots automatizados de spam.

---

### 1. Descripción del Proyecto y Mecanismo Elegido

Se seleccionó la **Opción E: Honeypot Avanzado + Análisis de Tiempo (Time-trap)**. Este mecanismo se basa en la idea de que los bots automatizados interactúan con las páginas web a nivel de código HTML (analizan el DOM y rellenan todos los campos posibles de forma automática e instantánea), mientras que los humanos completan los campos de forma visual y tardan cierto tiempo en leer y escribir.

El sistema de protección consta de tres capas de seguridad del lado del servidor:
1. **Honeypot (Campos Trampa):** Campos ocultos visualmente mediante CSS (`secondary_email` y `website_url`). Si estos campos contienen algún valor en el envío, el servidor asume de inmediato que la petición proviene de un bot y la rechaza.
2. **Time-trap (Trampa de Tiempo):** Registra el timestamp del servidor en el momento de carga del formulario. Si el formulario es enviado en menos de **2 segundos** desde su generación, la petición es rechazada como sospechosa de automatización.
3. **Firma Criptográfica (Anti-manipulación):** El timestamp de carga es firmado utilizando una clave secreta (`config('app.key')`) y el ID de sesión del usuario para evitar que un atacante altere el timestamp (por ejemplo, enviando una fecha pasada falsa) o reuse tokens válidos desde otras sesiones.

---

### 2. Requisitos Previos

Antes de instalar este proyecto, asegúrate de tener instalado en tu sistema:
- **PHP 8.3 o superior** (este proyecto fue desarrollado y probado con PHP 8.5.4).
- **Composer** (gestor de dependencias de PHP).
- **Node.js** (v24 o superior) y **NPM** (v11 o superior).
- **PostgreSQL** (servidor de base de datos ejecutándose en el puerto 5432).
- **Git** (control de versiones).

*Nota: No se requiere ninguna cuenta externa ni claves de API (como Cloudflare, Google o hCaptcha) ya que esta solución es 100% nativa y autohospedada.*

---

### 3. Claves de Proveedores Externos

Debido a que se implementó la **Opción E (Honeypot + Time-trap)**, **no se requieren credenciales o secretos de proveedores externos**. 
Toda la lógica de cifrado y firmado de seguridad se basa en la clave local de la aplicación (`APP_KEY` definida en tu archivo `.env`), lo que simplifica la configuración y la puesta en marcha local, además de eliminar dependencias externas y problemas de privacidad de datos.

---

### 4. Instrucciones de Instalación

Sigue estos pasos detallados para configurar y desplegar el proyecto desde un clon limpio:

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/tu-usuario/INF781-Tarea4-Llanos.git
   cd INF781-Tarea4-Llanos
   ```

2. **Instalar dependencias de PHP:**
   ```bash
   composer install
   ```

3. **Instalar dependencias de Node y compilar assets frontend:**
   ```bash
   npm install
   npm run build
   ```

4. **Configurar las variables de entorno:**
   Copia el archivo de plantilla `.env.example` para crear tu `.env`:
   ```bash
   copy .env.example .env
   ```
   Abre el archivo `.env` y asegúrate de que la sección de base de datos PostgreSQL apunte a tu servidor local:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=inf781_tarea4
   DB_USERNAME=postgres
   DB_PASSWORD=
   ```

5. **Generar la clave de la aplicación:**
   ```bash
   php artisan key:generate
   ```

6. **Crear base de datos y ejecutar las migraciones:**
   Crea la base de datos `inf781_tarea4` en tu PostgreSQL y luego ejecuta:
   ```bash
   php artisan migrate
   ```

---

### 5. Ejecución en Servidor Local

1. **Iniciar el servidor de desarrollo de Laravel:**
   ```bash
   php artisan serve
   ```
2. **Acceder a la aplicación:**
   Abre tu navegador e ingresa a `http://127.0.0.1:8000`.
3. **Formulario Protegido:**
   El formulario de **Registro Público** está protegido y se puede visitar directamente en:
   `http://127.0.0.1:8000/register`

---

### 6. Ejecución de Pruebas Automatizadas

El proyecto incluye una suite completa de pruebas unitarias y de integración para garantizar que el mecanismo CAPTCHA funciona correctamente bajo diferentes condiciones de ataque y uso normal.

Para ejecutar todas las pruebas, utiliza el siguiente comando:
```bash
php artisan test
```

#### Resultado Esperado:
Deberías ver que las pruebas pasan exitosamente, mostrando un reporte similar a:
```text
  PASS  Tests\Feature\CaptchaAlternativeTest
  ✓ successful registration with valid captcha ...................... 0.05s
  ✓ registration fails if honeypot field is filled ................... 0.02s
  ✓ registration fails if submitted too fast ......................... 0.01s
  ✓ registration fails if signature is invalid ....................... 0.01s
  ...
  Tests:    29 passed (74 assertions)
  Duration: 2.32s
```

---

### 7. Decisiones de Diseño

El diseño de esta solución se enfoca en resolver los tres vectores de ataque más comunes de los bots de spam simples, manteniendo una experiencia de usuario (UX) impecable y sin fricciones. Se eligió el Honeypot Avanzado + Análisis de Tiempo porque a diferencia de soluciones basadas en widgets visuales (como reCAPTCHA v2 o hCaptcha), este mecanismo no requiere la intervención activa del usuario (no es necesario hacer clic en imágenes de semáforos o resolver rompecabezas criptográficos complejos), haciéndolo 100% accesible para personas que usan tecnologías de asistencia.

Para el Honeypot, se utilizaron dos campos con nombres comunes e incitantes: `secondary_email` y `website_url`. Estos campos están completamente ocultos para los usuarios reales mediante estilos CSS inline con `display: none; visibility: hidden; position: absolute; left: -9999px;` y poseen la etiqueta `aria-hidden="true"` junto con `tabindex="-1"`. Esto previene que los lectores de pantalla confundan a usuarios con discapacidades visuales o que se navegue accidentalmente a ellos mediante la tecla Tab, asegurando que solo un bot automatizado que analice directamente el árbol DOM caiga en la trampa de rellenarlos.

La trampa de tiempo (Time-trap) se diseñó con un límite mínimo de 2 segundos. Se determinó que es humanamente imposible completar el formulario de registro (Nombre, Correo, Contraseña, Confirmar Contraseña) y hacer clic en enviar en menos de ese tiempo. Sin embargo, para evitar ataques donde un atacante intercepte el token de tiempo o genere un script que altere el valor de `captcha_time` enviando una fecha lejana del pasado (ej: hace 1 hora), implementamos una firma criptográfica HMAC con la App Key y el ID de sesión del usuario. Esto previene la manipulación de los datos del cliente, haciendo que cualquier cambio de valor invalide la firma y cause el rechazo automático en el backend.

---

### 8. Capturas de Pantalla del Formulario Funcionando

Las siguientes capturas de pantalla ilustran el funcionamiento del formulario bajo distintos escenarios:

#### Escenario 1: Registro Exitoso (Mecanismo validado correctamente)
El usuario es un humano real, rellena los datos con un tiempo normal y los campos trampa permanecen vacíos. El registro se completa satisfactoriamente.

![Registro Exitoso](docs/screenshots/registro_exitoso.png)

#### Escenario 2: Rechazo por Honeypot (Actividad automatizada detectada)
El bot de spam rellenó los campos invisibles `secondary_email` o `website_url`. El servidor intercepta la petición y muestra el error correspondiente de validación.

![Rechazo por Honeypot](docs/screenshots/registro_fallido_honeypot.png)

#### Escenario 3: Rechazo por Time-trap (Envío demasiado rápido)
El envío se realizó en menos de 2 segundos desde la carga del formulario, activando la trampa de tiempo del servidor.

![Rechazo por Tiempo](docs/screenshots/registro_fallido_tiempo.png)

---

### 9. Licencia y Autor

- **Autor:** Llanos (Estudiante de INF781 - Seguridad de Software)
- **Docente:** M. Sc. Huáscar Fedor Gonzales Guzmán
- **Universidad:** Universidad Autónoma Tomás Frías (UATF)
- **Licencia:** MIT - Software Libre
