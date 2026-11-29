import { test } from 'node:test';
import assert from 'node:assert/strict';
import { iniciarBusquedaProductos } from './pos-busqueda.js';

function preparar(datos = [
    { id: '00123Ab', nombre: 'Helado de Vainilla' },
    { id: '12345', nombre: 'Paleta de Frutilla' },
]) {
    const input = new EventTarget();
    input.value = '';
    const tarjetas = datos.map(dataset => ({ dataset, hidden: false }));
    const mensaje = { hidden: true };
    iniciarBusquedaProductos(input, { querySelectorAll: () => tarjetas }, mensaje);
    const buscar = valor => {
        input.value = valor;
        input.dispatchEvent(new Event('input'));
        return tarjetas.filter(tarjeta => !tarjeta.hidden).map(tarjeta => tarjeta.dataset.id);
    };
    return { input, tarjetas, mensaje, buscar };
}

test('filtra nombre y código parcial sin distinguir mayúsculas y conserva ceros', () => {
    const { buscar } = preparar();
    assert.deepEqual(buscar('  VAIN  '), ['00123Ab']);
    assert.deepEqual(buscar('123a'), ['00123Ab']);
    assert.deepEqual(buscar('00123'), ['00123Ab']);
    assert.deepEqual(buscar('123'), ['00123Ab', '12345']);
    assert.deepEqual(buscar('FRUT'), ['12345']);
});

test('comunica ausencia de coincidencias y restaura las mismas tarjetas al limpiar', () => {
    const { buscar, tarjetas, mensaje } = preparar();
    const primera = tarjetas[0];
    assert.deepEqual(buscar('inexistente'), []);
    assert.equal(mensaje.hidden, false);
    assert.deepEqual(buscar(''), ['00123Ab', '12345']);
    assert.equal(mensaje.hidden, true);
    assert.equal(tarjetas[0], primera);
});

test('no confunde un catálogo vacío con búsqueda sin coincidencias', () => {
    const { buscar, mensaje } = preparar([]);
    buscar('algo');
    assert.equal(mensaje.hidden, true);
});

test('el Enter del lector no inicia una venta ni altera el texto escaneado', () => {
    const { input, buscar } = preparar();
    assert.deepEqual(buscar('00123Ab'), ['00123Ab']);
    const enter = new Event('keydown', { cancelable: true });
    Object.defineProperty(enter, 'key', { value: 'Enter' });
    input.dispatchEvent(enter);
    assert.equal(enter.defaultPrevented, true);
    assert.equal(input.value, '00123Ab');
});
