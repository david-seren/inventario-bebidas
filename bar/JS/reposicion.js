const URL_OBTENER = 'obtener_bebidas.php';
const URL_REGISTRAR = 'registrar_movimiento.php';

let bebidasCache = [];

document.addEventListener('DOMContentLoaded', cargarSelectBebidas);

async function cargarSelectBebidas() {
    try {
        const respuesta = await fetch(URL_OBTENER);
        const datos = await respuesta.json();

        if (!datos.exito) {
            console.error('Error al cargar bebidas:', datos.mensaje);
            return;
        }

        bebidasCache = datos.bebidas;

        const select = document.getElementById('select-bebida');
        select.innerHTML = '';
        datos.bebidas.forEach(bebida => {
            const opcion = document.createElement('option');
            opcion.value = bebida.id;
            opcion.textContent = bebida.nombre;
            select.appendChild(opcion);
        });

        actualizarPrecioSugerido();

    } catch (error) {
        console.error('Error de red al cargar bebidas:', error);
    }
}

function actualizarPrecioSugerido() {
    const idSeleccionado = document.getElementById('select-bebida').value;
    const bebida = bebidasCache.find(b => b.id == idSeleccionado);
    if (bebida) {
        document.getElementById('input-precio').value = bebida.precio_compra;
    }
}

document.getElementById('select-bebida').addEventListener('change', actualizarPrecioSugerido);

document.getElementById('form-reposicion').addEventListener('submit', async (evento) => {
    evento.preventDefault();

    const id = document.getElementById('select-bebida').value;
    const cantidad = document.getElementById('input-cantidad').value;
    const precio = document.getElementById('input-precio').value;
    const mensaje = document.getElementById('mensaje-resultado');

    try {
        const respuesta = await fetch(URL_REGISTRAR, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&tipo=ENTRADA&cantidad=${cantidad}&precio_compra=${precio}`
        });

        const datos = await respuesta.json();

        if (datos.exito) {
            mensaje.textContent = `Entrada registrada. Nuevo stock: ${datos.nuevo_stock}`;

            mensaje.classList.remove('mensaje-error');
            mensaje.classList.remove('mensaje-exito');

            // Fuerza al navegador a recalcular estilos
            void mensaje.offsetWidth;

            mensaje.classList.add('mensaje-exito');


            document.getElementById('form-reposicion').reset();
            await cargarSelectBebidas();
        } else {
            mensaje.textContent = datos.mensaje;

            mensaje.classList.remove('mensaje-exito');
            mensaje.classList.remove('mensaje-error');

            void mensaje.offsetWidth;

            mensaje.classList.add('mensaje-error');
        }
        
    } catch (error) {
        mensaje.textContent = 'No se pudo conectar con el servidor';
        mensaje.classList.remove('mensaje-exito');
        mensaje.classList.add('mensaje-error');
    }
});

