for (const formulario of document.querySelectorAll('form[data-estado-actual]')) {
    const estado = formulario.elements.estado;
    const nota = formulario.elements.nota_cierre;
    const etiqueta = nota.closest('label');

    function mostrarNota() {
        const vaAFinalizar = estado.value === 'Finalizada' && formulario.dataset.estadoActual !== 'Finalizada';
        etiqueta.hidden = !vaAFinalizar;
        nota.disabled = !vaAFinalizar;
    }

    estado.addEventListener('change', mostrarNota);
    mostrarNota();
}
