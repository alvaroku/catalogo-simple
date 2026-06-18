# 🛍️ Catálogo de Productos

Plataforma para catálogo de productos. Sistema sencillo de gestión de tienda con carrito de compras, gestión de pedidos y notificaciones automáticas.

---

## 📋 Tabla de Contenidos

- [Características Principales](#características-principales)
- [Para Usuarios](#para-usuarios)
- [Para Administradores](#para-administradores)
- [Requisitos del Sistema](#requisitos-del-sistema)
- [Instalación](#instalación)

---

## ✨ Características Principales

### 🎯 Sistema Robusto de Pedidos
- **Flujo de Aprobación**: Los pedidos no se confirman automáticamente, requieren aprobación del administrador
- **Stock Seguro**: El inventario solo se reduce cuando un pedido es confirmado por el equipo
- **Historial Completo**: Seguimiento detallado de todos los pedidos desde la colocación hasta la entrega

### 📧 Notificaciones Inteligentes
- **Emails Profesionales**: Confirmación de pedido, actualizaciones de estado y notificaciones de devolución
- **Plantillas Personalizadas**: Diseño responsivo con branding personalizado
- **Multi-destinatario**: Los administradores reciben notificaciones automáticas de nuevos pedidos

### 💳 Gestión de Pedidos Flexible
- **Devoluciones Parciales**: Devuelve cantidad específica de artículos sin afectar el resto
- **Seguimiento de Devoluciones**: Control detallado de qué items han sido devueltos
- **Múltiples Estados**: Pendiente, Confirmado, Cancelado, Devuelto

---

## 👥 Para Usuarios

### 🏠 Panel de Usuario

#### **Catálogo de Productos**
- Navega por todos los productos disponibles
- Visualiza precios, descripciones e imágenes
- Información de disponibilidad en stock

#### **🛒 Carrito de Compras**
- Agrega productos al carrito fácilmente
- Revisa el resumen antes de confirmar
- Cálculo automático de totales
- **Nota Importante**: Se requiere login para procesar la compra

#### **✅ Realizar Pedido**
1. Completa tu carrito
2. Haz clic en "Procesar Pedido"
3. Recibe confirmación por email
4. Tu pedido estará **pendiente de confirmación** del equipo de administradores
5. Recibirás email cuando sea confirmado

#### **📦 Mis Pedidos**
- Accede desde el menú principal
- **Ver todos tus pedidos** con estado actual:
  - 🟡 **PENDIENTE**: Esperando confirmación del equipo
  - 🟢 **CONFIRMADO**: Pedido aprobado y stock reservado
  - 🔴 **CANCELADO**: Pedido rechazado
  - 🔄 **DEVUELTO**: Item(s) devuelto(s)

- **Detalles del Pedido**:
  - Lista completa de artículos
  - Cantidades y precios
  - Fecha de pedido
  - Estado actual

#### **🔄 Devoluciones**
1. Abre un pedido confirmado
2. Haz clic en "Devolver Artículos"
3. Selecciona la cantidad de cada item a devolver
4. Confirma la devolución
5. El equipo procesará tu solicitud y recibirás email de confirmación

#### **👤 Cuenta de Usuario**
- Registro fácil con email y contraseña
- Acceso seguro a tu historial de pedidos
- Recibe todas las notificaciones en tu email registrado

---

## 👨‍💼 Para Administradores

### 🎛️ Panel de Administración

#### **📊 Gestión de Pedidos**
- **Filtrar por Estado**: Ver pendientes, confirmados, cancelados o devueltos
- **Detalles Completos**: Cliente, items, cantidades, precio total
- **Acciones Rápidas**:
  - ✅ **Confirmar**: Aprueba el pedido y reduce stock automáticamente
  - ❌ **Cancelar**: Rechaza el pedido sin afectar stock
  - 🔄 **Procesar Devoluciones**: Gestiona devoluciones parciales

#### **👥 Gestión de Usuarios**
- Crea nuevas cuentas de usuario
- Asigna roles (usuario, administrador)
- Lista de todos los usuarios registrados

#### **📦 Gestión de Productos**
- Agrega nuevos productos con:
  - Nombre, descripción, precio
  - Cantidad en stock
  - Imágenes
- Edita productos existentes
- Controla el inventario
- Desactiva productos si es necesario

#### **📧 Notificaciones Automáticas**
El sistema envía emails automáticamente en estos eventos:
- **Nuevo Pedido**: Notificación a todos los administradores
- **Confirmación de Pedido**: Al usuario (pedido aprobado)
- **Cancelación de Pedido**: Al usuario (pedido rechazado)
- **Devolución**: Al usuario (cuando se procesa)
- **Cambios de Estado**: Notificación en tiempo real

#### **📝 Notas de Pedido**
- Agrega comentarios privados a cada pedido
- Registra detalles importantes del cliente
- Historial de notas para referencia futura

---

## 🖇️ Requisitos del Sistema

### Servidor
- **PHP**: 7.0 o superior
- **Base de Datos**: MySQL 5.7 / MariaDB 10.2+
- **Servidor Web**: Apache/Nginx

### Conexión
- **Email SMTP**: Para notificaciones (configurado con TLS)
- **SSL/HTTPS**: Recomendado para producción

### Cliente (Navegador)
- **Navegadores Modernos**: Chrome, Firefox, Safari, Edge
- **JavaScript**: Habilitado (para validaciones y interactividad)

---

## 🚀 Instalación

### 1️⃣ Preparar Base de Datos

```bash
# Importar el esquema de base de datos
mysql -u usuario -p base_de_datos < database.sql
```

### 2️⃣ Configurar la Aplicación

Edita `src/includes/config.example.php` con tus parámetros y renombralo a `config.php`:

```php
// Base de datos
'DB_HOST'     => 'tu_servidor',
'DB_USER'     => 'tu_usuario',
'DB_PASSWORD' => 'tu_contraseña',
'DB_NAME'     => 'tu_base_de_datos',

// Email
'MAIL_HOST'   => 'tu_servidor_smtp',
'MAIL_PORT'   => 587,
'MAIL_FROM'   => 'tu_email@dominio.com',
'MAIL_USER'   => 'tu_usuario_smtp',
'MAIL_PASS'   => 'tu_contraseña_smtp',
```

### 3️⃣ Instalar Dependencias

```bash
composer install
```

### 4️⃣ Dar Permisos de Carpetas

```bash
chmod 755 uploads/
chmod 755 uploads/products/
```

### 5️⃣ Acceder a la Aplicación

```
http://localhost/creacionesmonsiproductos/
```

---

## 📞 Soporte

Para reportar problemas o solicitar ayuda:
- 📧 Email: support@akudev.com.mx
- 🌐 Web: https://akudev.com.mx

---

## 🎨 Flujo General de Uso

```
┌─────────────────────────────────────────────────────┐
│              🏪 USUARIO FINAL                       │
├─────────────────────────────────────────────────────┤
│  1. Navega Catálogo → 2. Agrega al Carrito         │
│  3. Confirma Pedido → 4. Recibe Email              │
│  5. Pedido PENDIENTE → Espera Confirmación         │
│  6. Email: Pedido CONFIRMADO → Listo              │
│  7. Puedo Ver en "Mis Pedidos"                     │
│  8. Opcionalmente: Devolver Artículos              │
└─────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────┐
│         👨‍💼 ADMINISTRADOR                            │
├─────────────────────────────────────────────────────┤
│  1. Recibe notificación de nuevo pedido             │
│  2. Revisa detalles en "Gestión de Pedidos"        │
│  3. Confirma o Cancela → Email enviado             │
│  4. Gestiona devoluciones cuando usuario lo pide   │
│  5. Mantiene actualizado el catálogo               │
└─────────────────────────────────────────────────────┘
```
