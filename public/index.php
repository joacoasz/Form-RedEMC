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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <main class="container py-5">
        <div class="row g-4">
            <section class="col-12 col-lg-5" id="ingreso">
                <h1 class="h4">Ingreso de datos</h1>
                
            </section>

            <section class="col-12 col-lg-7" id="listado">
                <h2 class="h4">Listado de datos</h2>
                
            </section>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>
