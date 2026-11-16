/* =========================================================
   tema.js
   - Aplica el tema guardado (claro u oscuro) antes de pintar la página,
     para que no haya un parpadeo al cambiar de página.
   - Marca <html> con la clase "js" para que el CSS sepa que hay JavaScript
     (el menú hamburguesa solo se oculta si JavaScript funciona).
   Se carga en el <head> (ver php/head.php).
   ========================================================= */
(function () {
    var raiz = document.documentElement;
    raiz.classList.add('js');

    try {
        var guardado = localStorage.getItem('tema');
        if (guardado === 'claro' || guardado === 'oscuro') {
            raiz.setAttribute('data-tema', guardado);
        }
    } catch (error) {
        /* Si el navegador bloquea el almacenamiento se queda el tema oscuro. */
    }
})();
