const URL_OBTENER = 'obtener_bebidas.php';
const URL_REGISTRAR_MERMA = 'registrar_merma.php';

document.addEventListener('DOMContentLoaded', cargarSelectBebidas);

async function cargarSelectBebidas() {
    try {
        const respuesta = await fetch(URL_OBTENER);
        const datos = await respuesta.json();

        if (!datos.exito) return;

        const select = document.getElementById('select-bebida');
        datos.bebidas.forEach(bebida => {
            const opcion = document.createElement('option');
            opcion.value = bebida.id;
            opcion.textContent = bebida.nombre;
            select.appendChild(opcion);
        });
    } catch (error) {
        console.error('Error al cargar bebidas:', error);
    }
}

document.getElementById('select-motivo').addEventListener('change', (evento) => {
    const contenedorOtro = document.getElementById('contenedor-otro');
    contenedorOtro.style.display = evento.target.value === 'Otro' ? 'block' : 'none';
});

document.getElementById('form-merma').addEventListener('submit', async (evento) => {
    evento.preventDefault();

    const id = document.getElementById('select-bebida').value;
    const cantidad = document.getElementById('input-cantidad').value;
    const selectMotivo = document.getElementById('select-motivo').value;
    const textareaOtro = document.getElementById('textarea-otro').value.trim();
    const mensaje = document.getElementById('mensaje-resultado');

    const motivoFinal = selectMotivo === 'Otro' ? textareaOtro : selectMotivo;

    if (!motivoFinal) {
        mensaje.textContent = 'Debes especificar un motivo';
        mensaje.style.color = 'red';
        return;
    }

    try {
        const respuesta = await fetch(URL_REGISTRAR_MERMA, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&cantidad=${cantidad}&motivo=${encodeURIComponent(motivoFinal)}`
        });

        const datos = await respuesta.json();
        
        if (datos.exito) {
            mensaje.textContent = `Merma registrada. Nuevo stock: ${datos.nuevo_stock}`;

            mensaje.classList.remove('mensaje-error');
            mensaje.classList.remove('mensaje-exito');

            void mensaje.offsetWidth;

            mensaje.classList.add('mensaje-exito');

            document.getElementById('form-merma').reset();
            document.getElementById('contenedor-otro').style.display = 'none';
        } else {
            mensaje.textContent = datos.mensaje;

            mensaje.classList.remove('mensaje-exito');
            mensaje.classList.remove('mensaje-error');

            void mensaje.offsetWidth;

            mensaje.classList.add('mensaje-error');
        }

    } catch (error) {
        mensaje.textContent = 'No se pudo conectar con el servidor';
        mensaje.style.color = 'red';
    }
});