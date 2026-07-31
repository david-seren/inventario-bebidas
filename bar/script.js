const URL_OBTENER = 'obtener_bebidas_completo.php';
const URL_REGISTRAR = 'registrar_movimiento.php';
const URL_REGISTRAR_FORMATO = 'registrar_venta_formato.php';

document.addEventListener('DOMContentLoaded', cargarBebidas);
setInterval(cargarBebidas, 5000);

async function cargarBebidas() {
    try {
        const respuesta = await fetch(URL_OBTENER);
        const datos = await respuesta.json();

        if (!datos.exito) {
            console.error('Error al cargar bebidas:', datos.mensaje);
            return;
        }

        const contenedor = document.getElementById('contenedor-bebidas');
        contenedor.innerHTML = '';

        datos.bebidas.forEach(bebida => {
            contenedor.appendChild(crearTarjeta(bebida));
        });

    } catch (error) {
        console.error('Error de red al cargar bebidas:', error);
    }
}

function crearTarjeta(bebida) {
    const tarjeta = document.createElement('div');
    tarjeta.className = 'tarjeta-bebida';
    tarjeta.dataset.id = bebida.id;

    const tieneFormatos = bebida.formatos && bebida.formatos.length > 0;

    // Construimos el bloque de botones según el tipo de bebida
    let botonesHTML = '';

    if (tieneFormatos) {
    bebida.formatos.forEach(formato => {
        botonesHTML += `
            <div class="fila-formato">
                <button class="btn-formato" data-formato-id="${formato.id}">${formato.nombre_formato}</button>
                <button class="btn-corregir" data-formato-id="${formato.id}" data-nombre="${formato.nombre_formato}" data-ml="${formato.ml_por_formato}">↺</button>
            </div>
        `;
    });
    } else {
        botonesHTML = `
            <button class="btn-restar">+1</button>
            <button class="btn-corregir-unidad" data-id="${bebida.id}" data-nombre="${bebida.nombre}">↺</button>
        `;
    }

    tarjeta.innerHTML = `
        <h2>${bebida.nombre}</h2>
        <div class="botones">${botonesHTML}</div>
        <p class="stock">Stock: <span class="stock-valor">${bebida.stock_actual}</span> ${tieneFormatos ? 'ml' : ''}</p>
    `;

    // Conectamos los eventos según el tipo de tarjeta
    
    if (tieneFormatos) {
        tarjeta.querySelectorAll('.btn-formato').forEach(boton => {
            boton.addEventListener('click', () => registrarVentaFormato(boton.dataset.formatoId, tarjeta));
        });

        tarjeta.querySelectorAll('.btn-corregir').forEach(boton => {
            boton.addEventListener('click', () => {
                const confirmado = confirm(`¿Confirmas corregir 1 ${boton.dataset.nombre} (${boton.dataset.ml} ml)?`);
                if (confirmado) {
                    corregirFormato(boton.dataset.formatoId, tarjeta);
                }
            });
        });
    }
    
    else {
        tarjeta.querySelector('.btn-restar').addEventListener('click', () => registrarMovimiento(bebida.id, 'SALIDA', tarjeta));
        
        tarjeta.querySelector('.btn-corregir-unidad').addEventListener('click', () => {
            const confirmado = confirm(`¿Confirmas corregir 1 unidad de ${bebida.nombre}?`);
            if (confirmado) {
                corregirMovimientoUnidad(bebida.id, tarjeta);
            }
        });
    }

    return tarjeta;
}

async function registrarMovimiento(id, tipo, tarjeta) {
    try {
        const respuesta = await fetch(URL_REGISTRAR, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}&tipo=${tipo}`
        });
        const datos = await respuesta.json();

        if (datos.exito) {
            tarjeta.querySelector('.stock-valor').textContent = datos.nuevo_stock;
        } else {
            alert(datos.mensaje);
        }
    } catch (error) {
        alert('No se pudo conectar con el servidor');
    }
}

async function registrarVentaFormato(formatoId, tarjeta) {
    try {
        const respuesta = await fetch(URL_REGISTRAR_FORMATO, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `formato_id=${formatoId}`
        });
        const datos = await respuesta.json();

        if (datos.exito) {
            tarjeta.querySelector('.stock-valor').textContent = datos.nuevo_stock;
        } else {
            alert(datos.mensaje);
        }
    } catch (error) {
        alert('No se pudo conectar con el servidor');
    }
}

async function corregirFormato(formatoId, tarjeta) {
    try {
        const respuesta = await fetch('corregir_formato.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `formato_id=${formatoId}`
        });
        const datos = await respuesta.json();

        if (datos.exito) {
            tarjeta.querySelector('.stock-valor').textContent = datos.nuevo_stock;
        } else {
            alert(datos.mensaje);
        }
    } catch (error) {
        alert('No se pudo conectar con el servidor');
    }
}

async function corregirMovimientoUnidad(id, tarjeta) {
    try {
        const respuesta = await fetch('corregir_movimiento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        });
        const datos = await respuesta.json();

        if (datos.exito) {
            tarjeta.querySelector('.stock-valor').textContent = datos.nuevo_stock;
        } else {
            alert(datos.mensaje);
        }
    } catch (error) {
        alert('No se pudo conectar con el servidor');
    }
}