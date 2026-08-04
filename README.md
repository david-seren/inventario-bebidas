# Inventario de Bebidas

Sistema de gestión de inventario de bebidas para bares y restaurantes, desarrollado como proyecto de portfolio. Permite registrar consumo manual, gestionar reposiciones de proveedor, controlar mermas, y prepara la base para integración con TPV y reportes analíticos.

## Stack tecnológico

- **Backend:** PHP 8 + PDO (sentencias preparadas, transacciones)
- **Base de datos:** MySQL
- **Frontend:** HTML, CSS, JavaScript (fetch API, sin frameworks)
- **Entorno local:** XAMPP

----------------Estado del proyecto-----------------

// HECHO 

- **Hito 1:** Diseño de base de datos 
- **Hito 2:** Conexión PDO segura
- **Hito 3:** Módulo BAR PEQUEÑO (registro manual)
- **Hito 4:** Módulo RESTAURANTE CON TPV (webhook)

//POR HACER 

- Hito 5: Dashboard y reportes analíticos

-------------Módulo BAR PEQUEÑO — funcionalidades------------

- **Venta de bebidas por unidad** -> (Agua, Refresco, Cerveza, Copa combinado)
- **Venta de bebidas fraccionadas por formato** -> (Barril de Cerveza → Caña/Tubo/Pinta; Vino → Copa/Botella), con stock gestionado en mililitros
- **Reposición de stock**  ->  con cantidad variable y precio de compra editable (se actualiza el coste de referencia)
- **Registro de mermas**  -> (rotura, caducidad, consumo interno) con motivo obligatorio
- **Corrección de errores**  ->  sin borrar el historial: cada corrección genera un movimiento compensatorio con nota explicativa, preservando la trazabilidad completa
- **Precios congelados por movimiento**  ->  protegiendo los reportes históricos frente a futuros cambios de precio
- **Auto-refresco**  ->  del panel de venta

---------------- Módulo RESTAURANTE CON TPV — funcionalidades------------------

- **Webhook de recepción de ventas** (`tpv/recibir_venta.php`), simulando la integración con un TPV real que avisa automáticamente al cerrar cada ticket
- **Autenticación por clave API**, evitando que peticiones no autorizadas alteren el stock
- **Soporte para bebidas por unidad y por formato** en el mismo ticket
- **Protección contra tickets duplicados** (columna `ticket_id`), evitando doble descuento ante reintentos de red
- **Bloqueo de fila (`FOR UPDATE`)** para evitar condiciones de carrera con ventas simultáneas
- **Ignora automáticamente productos ajenos a bebidas** (comida), sin romper el resto del ticket
- **Cancelación completa del ticket** si falta stock de cualquier producto, evitando descuentos parciales inconsistentes
- **Simulador visual** (`tpv/index_tpv.html`) para probar el flujo completo sin necesidad de un TPV real

## Decisiones de arquitectura destacadas

- **Historial inmutable:** `movimientos_stock` nunca se edita ni se borra; los errores se compensan con movimientos nuevos, etiquetados con una nota.

- **Coste proporcional:** en bebidas fraccionadas, el coste de compra de cada formato se calcula proporcionalmente aproximado a su capacidad (`(precio_compra / capacidad_total_ml) × ml_del_formato`), no como el coste completo del envase.

- **Separación de responsabilidades:** cada endpoint PHP resuelve una única acción (vender, corregir, reponer, dar de baja por merma), sin mezclar lógica.

- **Transacciones PDO** en toda operación que toca dos tablas a la vez, garantizando consistencia entre stock e historial.

## Instalación local

1. Clonar el repositorio dentro de `htdocs` de XAMPP
2. Importar `schema.sql` en MySQL
3. Copiar `config_DATABASE/credenciales.example.php` como `credenciales.php` y ajustar los datos de conexión
4. Acceder a `bar/index.html` vía `http://localhost/inventario-bebidas/bar/`


