// Aplica el tema guardado (claro u oscuro) y marca la pagina con la clase "js".
// Se carga en el head para que no parpadee al cambiar de pagina.
(function () {
    var raiz = document.documentElement;
    raiz.classList.add('js');

    try {
        var tema = localStorage.getItem('tema');
        if (tema === 'claro' || tema === 'oscuro') {
            raiz.setAttribute('data-tema', tema);
        }
    } catch (e) {
        // si el navegador bloquea localStorage se queda el tema oscuro
    }
})();
