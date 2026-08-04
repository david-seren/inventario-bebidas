const URL_OBTENER = '../bar/obtener_bebidas_completo.php';

document.addEventListener('DOMContentLoaded', cargarProductos);

async function cargarProductos() {
    try {
        const respuesta = await fetch(URL_OBTENER);
        const datos = await respuesta.json();

        if (!datos.exito) {
            console.error('Error al cargar bebidas:', datos.mensaje);
            return;
        }

        const contenedor = document.getElementById('lista-productos');
        contenedor.innerHTML = '';

        datos.bebidas.forEach(bebida => {
            const tieneFormatos = bebida.formatos && bebida.formatos.length > 0;

            if (tieneFormatos) {
                // Una fila por cada formato (Caña, Tubo, Pinta, Copa, Botella y COpa)
                bebida.formatos.forEach(formato => {
                    contenedor.appendChild(crearFilaProducto({
                        nombre: `${bebida.nombre} - ${formato.nombre_formato}`,
                        precio: formato.precio_venta,
                        formatoId: formato.id
                    }));
                });
            } else {
                // Una fila para la bebida simple
                contenedor.appendChild(crearFilaProducto({
                    nombre: bebida.nombre,
                    precio: bebida.precio_venta,
                    id: bebida.id
                }));
            }
        });

        // Añadimos siempre un producto de comida "falso", para probar que se ignora
        contenedor.appendChild(crearFilaProducto({
            nombre: 'Hamburguesa (comida-no entra en stock)',
            precio: 8.00,
            id: 999
        }));

        actualizarTotal();

    } catch (error) {
        console.error('Error de red al cargar productos:', error);
    }
}

function crearFilaProducto({ nombre, precio, id = null, formatoId = null }) {
    const fila = document.createElement('div');
    fila.className = 'producto';
    fila.dataset.precio = precio;

    if (formatoId !== null) {
        fila.dataset.formatoId = formatoId;
    } else {
        fila.dataset.id = id;
    }

    fila.innerHTML = `
        <span class="nombre">${nombre}</span>
        <span class="precio">${parseFloat(precio).toFixed(2)}€</span>
        <input type="number" class="cantidad" min="0" value="0">
    `;

    fila.querySelector('.cantidad').addEventListener('input', actualizarTotal);

    return fila;
}

function actualizarTotal() {
    const productos = document.querySelectorAll('.producto');
    let total = 0;
    productos.forEach(producto => {
        const precio = parseFloat(producto.dataset.precio);
        const cantidad = parseInt(producto.querySelector('.cantidad').value) || 0;
        total += precio * cantidad;
    });
    document.getElementById('total').textContent = total.toFixed(2) + '€';
}

document.getElementById('btn-cobrar').addEventListener('click', async () => {
    const productos = document.querySelectorAll('.producto');
    const productosSeleccionados = [];

    productos.forEach(producto => {
        const cantidad = parseInt(producto.querySelector('.cantidad').value) || 0;
        if (cantidad > 0) {
            if (producto.dataset.formatoId) {
                productosSeleccionados.push({
                    formato_id: parseInt(producto.dataset.formatoId),
                    cantidad: cantidad
                });
            } else {
                productosSeleccionados.push({
                    id: parseInt(producto.dataset.id),
                    cantidad: cantidad
                });
            }
        }
    });

    if (productosSeleccionados.length === 0) {
        alert('Selecciona al menos una cantidad mayor a 0');
        return;
    }

    try {
        const respuesta = await fetch('recibir_venta.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer tpv_key_123'
            },
            body: JSON.stringify({
                ticket_id: 'TK-' + Date.now(),
                productos: productosSeleccionados
            })
        });

        const datos = await respuesta.json();
        document.getElementById('resultado').textContent = JSON.stringify(datos, null, 2);

        if (datos.exito) {
            cargarProductos();
        }

    } catch (error) {
        document.getElementById('resultado').textContent = 'Error de conexión: ' + error.message;
    }
});