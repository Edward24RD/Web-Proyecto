const formulario = document.querySelector('#buscador');
const campo = formulario.elements.q;
const resultados = document.querySelector('#resultados');
let espera;
let peticion;

campo.addEventListener('input', () => {
    clearTimeout(espera);
    peticion?.abort();
    espera = setTimeout(buscar, 200);
});

async function buscar() {
    peticion = new AbortController();
    const url = new URL(formulario.action);
    if (campo.value.trim()) url.searchParams.set('q', campo.value.trim());
    const pagina = url.href;
    url.searchParams.set('vista', 'resultados');
    try {
        const respuesta = await fetch(url, { signal: peticion.signal });
        if (respuesta.redirected || !respuesta.ok) {
            location.assign(pagina);
            return;
        }
        resultados.innerHTML = await respuesta.text();
        history.replaceState(null, '', pagina);
    } catch (error) {
        if (error.name !== 'AbortError') resultados.textContent = 'Pulsa Buscar para volver a intentarlo.';
    }
}
