<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro de personas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <header class="app-header">
        <div class="container">
            <h1 class="app-header__title">Registro de personas</h1>
            <p class="app-header__subtitle">Ingresá tus datos y consultá el listado actualizado al instante.</p>
        </div>
    </header>

    <main class="container app-main">
        <div class="view-tabs d-lg-none" role="tablist" aria-label="Secciones">
            <button type="button" class="view-tab is-active" role="tab" id="tab-ingreso"
                    aria-controls="panel-ingreso" aria-selected="true" data-view="ingreso">
                Ingresar
            </button>
            <button type="button" class="view-tab" role="tab" id="tab-listado"
                    aria-controls="panel-listado" aria-selected="false" data-view="listado">
                Listado <span class="view-tab__badge" id="tab-total">0</span>
            </button>
        </div>

        <div class="row g-4 align-items-start">
            <section class="col-12 col-lg-5 view-panel is-active" id="panel-ingreso"
                     role="tabpanel" aria-labelledby="tab-ingreso">
                <div class="panel">
                    <h2 class="panel__title">Ingreso de datos</h2>

                    <form id="persona-form" novalidate>
                        <div class="field">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre" name="nombre"
                                   autocomplete="name" maxlength="100" placeholder="Ej.: María Núñez"
                                   aria-describedby="nombre-error">
                            <div class="invalid-feedback" id="nombre-error"></div>
                        </div>

                        <div class="field">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   autocomplete="email" maxlength="254" placeholder="Ej.: maria@correo.com"
                                   aria-describedby="email-error">
                            <div class="invalid-feedback" id="email-error"></div>
                        </div>

                        <div class="field">
                            <label for="telefono" class="form-label">
                                Teléfono <span class="form-label__optional">(opcional)</span>
                            </label>
                            <input type="tel" class="form-control" id="telefono" name="telefono"
                                   autocomplete="tel-national" inputmode="numeric" placeholder="Ej.: 097680102"
                                   aria-describedby="telefono-hint telefono-error">
                            <div class="form-text" id="telefono-hint">Celular uruguayo: 9 dígitos, empezando con 09.</div>
                            <div class="invalid-feedback" id="telefono-error"></div>
                        </div>

                        <div class="alert alert-danger form-alert" id="form-alert" role="alert" hidden></div>

                        <button type="submit" class="btn btn-primary btn-submit" id="btn-submit">
                            <span class="spinner-border spinner-border-sm" aria-hidden="true" hidden></span>
                            <span class="btn-submit__text">Guardar</span>
                        </button>
                    </form>
                </div>
            </section>

            <section class="col-12 col-lg-7 view-panel" id="panel-listado"
                     role="tabpanel" aria-labelledby="tab-listado">
                <div class="panel">
                    <div class="panel__header">
                        <h2 class="panel__title">Listado de datos</h2>
                        <span class="panel__count" id="list-total"></span>
                    </div>

                    <div class="persona-list" id="persona-list" aria-live="polite" aria-busy="true"></div>

                    <nav class="pager" id="pager" aria-label="Paginación del listado" hidden>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="pager-prev">Anterior</button>
                        <span class="pager__status" id="pager-status"></span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="pager-next">Siguiente</button>
                    </nav>
                </div>
            </section>
        </div>
    </main>

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div class="toast app-toast" id="app-toast" role="status" aria-live="polite" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="app-toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar"></button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
