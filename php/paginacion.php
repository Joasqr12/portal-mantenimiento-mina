<?php
// Enlaces de páginas: « Anterior  1 2 3  Siguiente »
// Lo incluyen reportes.php y mensajes.php debajo de su tabla.
//
// Antes de incluirlo, la página define:
//   $pagina        número de la página que se está viendo (1, 2, 3...)
//   $totalPaginas  cuántas páginas hay en total
//   $urlPaginas    dirección base de los enlaces, por ejemplo 'reportes.php?f_estado=pendiente&'
//                  (aquí se le agrega pagina=N al final)

// Con una sola página no hace falta mostrar nada
if ($totalPaginas > 1): ?>
    <div class="paginacion no-imprimir" role="navigation" aria-label="Páginas">
        <?php if ($pagina > 1): ?>
            <a class="btn btn-chico btn-secundario" href="<?= htmlspecialchars($urlPaginas . 'pagina=' . ($pagina - 1)) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>Anterior
            </a>
        <?php endif; ?>

        <!-- Estructura repetitiva: un enlace por cada página -->
        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <?php if ($i === $pagina): ?>
                <span class="btn btn-chico" aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a class="btn btn-chico btn-secundario" href="<?= htmlspecialchars($urlPaginas . 'pagina=' . $i) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($pagina < $totalPaginas): ?>
            <a class="btn btn-chico btn-secundario" href="<?= htmlspecialchars($urlPaginas . 'pagina=' . ($pagina + 1)) ?>">
                Siguiente<span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </a>
        <?php endif; ?>
    </div>
<?php endif;
