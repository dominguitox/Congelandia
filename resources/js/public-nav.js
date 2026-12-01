const categorias = document.querySelector('[data-categorias-portada]');

if (categorias && 'ResizeObserver' in window) {
    let anterior = 0;
    const ajustar = () => {
        const enlaces = [...categorias.children];
        enlaces.forEach(item => { item.hidden = false; });
        const filasPermitidas = matchMedia('(max-width: 767.98px)').matches ? 2 : 1;
        const filas = [];
        for (const item of enlaces) {
            const top = item.offsetTop;
            if (!filas.includes(top)) filas.push(top);
            if (filas.length > filasPermitidas) item.hidden = true;
        }
    };
    new ResizeObserver(([entrada]) => {
        const ancho = entrada.contentRect.width;
        if (ancho !== anterior) {
            anterior = ancho;
            ajustar();
        }
    }).observe(categorias);
    window.addEventListener('resize', ajustar);
    document.fonts?.ready.then(ajustar);
}
