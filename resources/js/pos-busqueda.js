// Filtrar las tarjetas existentes conserva sus eventos, orden y estado de venta.
export function iniciarBusquedaProductos(input, grilla, sinResultados) {
    const tarjetas = [...grilla.querySelectorAll('.producto-card')];
    const normalizar = valor => String(valor ?? '').trim().toLocaleLowerCase('es');

    function filtrar() {
        const consulta = normalizar(input.value);
        let visibles = 0;
        tarjetas.forEach(tarjeta => {
            const coincide = normalizar(tarjeta.dataset.nombre).includes(consulta)
                || normalizar(tarjeta.dataset.id).includes(consulta);
            tarjeta.hidden = !coincide;
            if (coincide) visibles++;
        });
        sinResultados.hidden = !consulta || tarjetas.length === 0 || visibles > 0;
    }

    input.addEventListener('input', filtrar);
    // Algunos lectores envían Enter al terminar: no iniciar ninguna venta.
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) event.preventDefault();
    });
    filtrar();
}
