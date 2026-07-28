const URL_OBTENER = 'obtener_bebidas.php';
const URL_REGISTRAR = 'registrar_movimiento.php';

document.addEventListener('DOMContentLoaded', cargarSelectBebidas);

async function cargarSelectBebidas() {
    try {
        const respuesta = await fetch(URL_OBTENER);
        const datos = await respuesta.json();

        if (!datos.exito) {
            console.error('Error al cargar bebidas:', datos.mensaje);
            return;
        }

        const select = document.getElementById('select-bebida');
        datos.bebidas.forEach(bebida => {
            const opcion = document.createElement('option');
            opcion.value = bebida.id;
            opcion.textContent = bebida.nombre;
            select.appendChild(opcion);
        });

    } catch (error) {
        console.error('Error de red al cargar bebidas:', error);
    }
}

document.getElementById('form-reposicion').addEventListener('submit', async (evento) => {
    evento.preventDefault();

    const id = document.getElementById('select-bebida').value;
    const cantidad = document.getElementById('input-cantidad').value;
    const mensaje = document.getElementById('mensaje-resultado');

    try {
        const respuesta = await fetch(URL_REGISTRAR, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&tipo=ENTRADA&cantidad=${cantidad}`
        });

        const datos = await respuesta.json();

        if (datos.exito) {
            mensaje.textContent = `Entrada registrada. Nuevo stock: ${datos.nuevo_stock}`;
            mensaje.style.color = 'green';
            document.getElementById('form-reposicion').reset();
        } else {
            mensaje.textContent = datos.mensaje;
            mensaje.style.color = 'red';
        }

    } catch (error) {
        mensaje.textContent = 'No se pudo conectar con el servidor';
        mensaje.style.color = 'red';
    }
});