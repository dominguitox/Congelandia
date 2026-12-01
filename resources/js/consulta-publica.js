const panel = document.querySelector('[data-consulta]');

if (typeof panel?.showModal === 'function') {
    const clave = 'congelandia.consulta.v1';
    const lista = panel.querySelector('[data-consulta-lista]');
    const abrir = document.querySelector('[data-consulta-abrir]');
    const contador = abrir.querySelector('[data-consulta-total]');
    const cerrar = panel.querySelector('button[autofocus]');
    const vacia = panel.querySelector('[data-consulta-vacia]');
    const acciones = panel.querySelector('[data-consulta-acciones]');
    const unidades = panel.querySelector('[data-consulta-unidades]');
    const whatsapp = panel.querySelector('[data-consulta-whatsapp]');
    const estado = document.querySelector('[data-consulta-estado]');
    const estadoPanel = panel.querySelector('[data-consulta-estado-panel]');
    const botones = [...document.querySelectorAll('[data-consulta-agregar]')];
    const productos = new Map();

    function recuperarConsulta() {
        try {
            const guardados = JSON.parse(sessionStorage.getItem(clave) ?? '[]');
            if (!Array.isArray(guardados)) return;
            productos.clear();
            for (const item of guardados) {
                if (typeof item?.codigo === 'string' && typeof item.nombre === 'string'
                    && Number.isInteger(item.cantidad) && item.cantidad >= 1 && item.cantidad <= 999) {
                    productos.set(item.codigo, item);
                }
            }
        } catch {
            // La consulta sigue funcionando en esta página si no hay almacenamiento.
        }
    }

    function actualizarResumen() {
        const items = [...productos.values()];
        const total = items.reduce((suma, item) => suma + item.cantidad, 0);
        contador.textContent = total ? String(total) : '';
        abrir.setAttribute('aria-label', total ? `Mi consulta, ${total} unidades` : 'Mi consulta');
        vacia.hidden = total > 0;
        acciones.hidden = total === 0;
        unidades.textContent = total === 1 ? '1 unidad' : `${total} unidades`;
        if (total) {
            const mensaje = [
                'Hola, Congelandia. Quisiera consultar por estos productos:',
                '',
                ...items.map(({ codigo, nombre, cantidad }) => `- ${cantidad} × ${nombre} (${codigo})`),
                '',
                '¿Me pueden confirmar disponibilidad y precios? Gracias.',
            ].join('\n');
            const url = new URL(`https://wa.me/${panel.dataset.consulta}`);
            url.searchParams.set('text', mensaje);
            whatsapp.href = url.href;
        } else {
            whatsapp.removeAttribute('href');
        }

        for (const boton of botones) {
            const cantidad = productos.get(boton.dataset.codigo)?.cantidad ?? 0;
            boton.textContent = cantidad ? `Agregar (${cantidad})` : 'Agregar';
            boton.setAttribute('aria-label', cantidad
                ? `Agregar ${boton.dataset.nombre} a mi consulta (${cantidad} en la lista)`
                : `Agregar ${boton.dataset.nombre} a mi consulta`);
        }

        try {
            sessionStorage.setItem(clave, JSON.stringify(items));
        } catch {
            // Mantener la selección en memoria.
        }
    }

    function renderizarLista() {
        lista.replaceChildren();
        for (const item of productos.values()) {
            const fila = document.createElement('li');
            const nombre = document.createElement('span');
            nombre.className = 'pub-consulta__nombre';
            nombre.textContent = item.nombre;

            const cantidad = document.createElement('input');
            cantidad.className = 'pub-consulta__cantidad';
            cantidad.type = 'number';
            cantidad.min = '1';
            cantidad.max = '999';
            cantidad.value = item.cantidad;
            cantidad.setAttribute('aria-label', `Cantidad de ${item.nombre}`);
            cantidad.addEventListener('change', () => {
                const valor = cantidad.valueAsNumber;
                if (Number.isFinite(valor)) {
                    item.cantidad = Math.min(999, Math.max(1, Math.round(valor)));
                }
                cantidad.value = item.cantidad;
                actualizarResumen();
            });

            const quitar = document.createElement('button');
            quitar.type = 'button';
            quitar.className = 'pub-btn pub-btn--ghost pub-consulta__quitar';
            quitar.textContent = 'Quitar';
            quitar.setAttribute('aria-label', `Quitar ${item.nombre} de mi consulta`);
            quitar.addEventListener('click', () => {
                const siguiente = fila.nextElementSibling ?? fila.previousElementSibling;
                productos.delete(item.codigo);
                fila.remove();
                actualizarResumen();
                (siguiente?.querySelector('button') ?? cerrar).focus();
                estadoPanel.textContent = `${item.nombre}: quitado de mi consulta.`;
            });

            fila.append(nombre, cantidad, quitar);
            lista.append(fila);
        }
    }

    for (const boton of botones) {
        boton.addEventListener('click', () => {
            const { codigo, nombre } = boton.dataset;
            const cantidad = Math.min((productos.get(codigo)?.cantidad ?? 0) + 1, 999);
            productos.set(codigo, { codigo, nombre, cantidad });
            renderizarLista();
            actualizarResumen();
            estado.textContent = `${nombre}: ${cantidad} en mi consulta.`;
        });
    }

    recuperarConsulta();
    renderizarLista();
    actualizarResumen();
    abrir.addEventListener('click', () => {
        estadoPanel.textContent = '';
        // Capturar el invocador también en navegadores que no enfocan al hacer clic.
        abrir.focus();
        panel.showModal();
    });
    abrir.hidden = false;
    window.addEventListener('pageshow', ({ persisted }) => {
        if (persisted) {
            if (panel.open) panel.close();
            recuperarConsulta();
            renderizarLista();
            actualizarResumen();
        }
    });
    botones.forEach(boton => { boton.hidden = false; });
    document.querySelectorAll('[data-consulta-directa]').forEach(enlace => { enlace.hidden = true; });
}
