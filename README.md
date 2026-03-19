# Sistema de Programación de Cargas — TRANSPORTES LASAMA LTDA.
Version 1.0

## Requisitos
- PHP 7.4+ con extensiones: pdo_mysql, zip, xml, gd
- MySQL / MariaDB 5.7+
- Composer (para dependencias PHP)
- Windows Server 2019 con IIS (o Apache/Nginx)

## Instalación

### 1. Dependencias PHP
```bash
cd /ruta/del/sistema
composer install
```

### 2. Variables de Entorno
Copiar `.env` y ajustar los valores:
```
APP_ENV=production
DB_HOST=localhost
DB_NAME=lasama_cargas
DB_USER=lasama_cargas
DB_PASS=su_password_aqui
APP_URL=http://cargas.lasama.cl/
```

Para el ambiente de **prueba**, copiar como `.env` en el directorio del sitio de test:
```
APP_ENV=test
DB_NAME=lasama_cargas_test
APP_URL=http://localhost:8080/
```

### 3. Instalar Base de Datos
Acceder a `http://su-servidor/transporte/install.php` desde el navegador.
- Ingresar parámetros de conexión MySQL
- Crear usuario admin
- El instalador crea todas las tablas y datos semilla

**Eliminar `install.php` después de la instalación.**

### 4. IIS (Windows Server 2019)
- Crear dos sitios IIS:
  - **Producción**: apuntar a `C:\inetpub\wwwroot\cargas\`, puerto 80
  - **Prueba**: apuntar a `C:\inetpub\wwwroot\cargas-test\`, puerto 8080
- Instalar módulo **URL Rewrite** para IIS
- El `web.config` incluido configura rutas y protección de directorios

### 5. Permisos de Carpetas (Windows)
El usuario de IIS (IUSR o ApplicationPoolIdentity) necesita escritura en:
```
uploads\          → para archivos de programación subidos
backup\dumps\     → para archivos de respaldo SQL
```

## Estructura
```
transporte/
├── config.php            # Configuración principal
├── install.php           # Instalador (eliminar post-instalación)
├── dashboard.php         # Panel principal
├── login.php / logout.php
├── viajes/               # Gestión de viajes
├── programacion/         # Importar archivos XLS/CSV
├── tarjetas/             # Control tarjetas de emergencia
├── maestros/             # CRUD de maestros
├── informes/             # Informes y exportaciones
├── backup/               # Respaldo de base de datos
├── includes/             # Config, funciones, menú, FileParser
├── assets/               # CSS, JS
├── uploads/              # Archivos subidos (NO en git)
└── vendor/               # Composer (NO en git)
```

## Roles de Usuario
| Rol       | Descripción                                    |
|-----------|------------------------------------------------|
| admin     | Acceso total + maestros + usuarios + backup    |
| trafico   | Viajes, programación, tarjetas, informes       |
| operador  | Ver viajes, cambiar estado, asignar recursos   |
| consulta  | Solo lectura                                   |

## Formato del Archivo de Programación
Columnas esperadas (separador ; o coma):
```
Nº de transporte | Cliente | Descp. Centro | FH Citación | Tipo | Pallet Cg | Pallet Fr | Observaciones | Fec.Prog.
```
- Múltiples filas por Nº de Transporte = múltiples paradas de carga
- La **última fila** de cada grupo = **Destino**
- `fh_real` = `FH Citación - 1 hora` (configurable en tabla configuraciones)
