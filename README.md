# Proyecto CALJIM — Web V1 Terminada

Plataforma web integral para la gestión de material pétreo, transporte, alquiler de maquinaria pesada, talento humano y facturación electrónica en Paquisha, Zamora Chinchipe.

## Estado actual del proyecto (Web V1 — 100% / Sprints 1–8)
- **Entorno y arquitectura**: **PHP 8.2** y **Laravel 11** bajo arquitectura **MVC** (Cliente–Servidor en 3 capas) con **MySQL / MariaDB** (`caljim_db`, 12 tablas relacionales InnoDB).
- **Autenticación y seguridad (`RNF-04`)**:
  - Inicio de sesión, registro público de clientes y control de acceso basado en roles (**RBAC**: Administrador, Operario y Cliente).
  - Contraseñas cifradas con **Bcrypt** (12 rondas), validación de fortaleza, **CAPTCHA SVG**, protección **Anti-CSRF** y recuperación de contraseña en 3 pasos.
- **Módulo 1 — Materiales e Inventario (`RF-01`, `RF-02`)**: CRUD de materiales pétreos, alertas de stock mínimo y calculadora interactiva de volumen en $\text{m}^3$ con IVA (15%).
- **Módulo 2 — Pedidos y Telemetría GPS (`RF-03`, `RF-04`, `RF-05`)**: Flujo tripartito de pedidos (Cliente, Operario y Administración), exportación CSV y mapa satelital en vivo con **Leaflet.js + OpenStreetMap**.
- **Módulo 3 — Flota y Mantenimiento (`RF-06`, `RF-07`)**: Control de maquinaria, horómetro con alertas preventivas y reportes de mantenimiento preventivo/correctivo.
- **Módulo 4 — Talento Humano y Nómina (`RF-08`, `RF-09`)**: Marcación digital de jornadas, cálculo de horas normales/extra, liquidación de nómina y comprobantes **PDF** con **DomPDF**.
- **Módulo 5 — Mensajería, Facturación y Analítica (`RF-10`, `RF-11`, `RF-12`)**:
  - Canal de mensajería interna operativa entre roles.
  - Emisión de facturas electrónicas con IVA 15% y descarga **PDF** con **DomPDF**.
  - Dashboard gerencial ejecutivo con gráficos interactivos en **Chart.js** y gestión de personal, clientes y perfil.
