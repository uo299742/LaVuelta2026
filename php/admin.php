<?php
// Declarar el uso estricto de tipos
declare(strict_types=1);
// Cargar el controlador de administración
require_once 'controladorAdmin.php';
// Crear una instancia del controlador
$controlador = new ControladorAdmin();
// Obtener el contenido dinámico para el <main>
$contenidoMain = $controlador->obtenerContenidoMain();
?>

<!DOCTYPE HTML>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Administración</title>

    <!-- Metadatos del proyecto -->
    <meta name="author" content="Jean Carlo Garzón Ramírez" />
    <meta name="description" content="Panel de administración de LaVuelta2026" />

    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <link rel="icon" href="../multimedia/ciclista-favicon.png" />
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css" />

    <script src="../js/buscador.js" defer></script>
    <script src="../js/menu.js" defer></script>
</head>

<body>

<header>
    <h1><a href="../index.html" title="Página principal">LaVuelta2026</a></h1>

    <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>

    <nav>
        <a href="../index.html" title="Página principal">Inicio</a>
        <a href="../ciclista.html" title="Información del ciclista">Ciclista</a>
        <a href="../equipo.html" title="Información del equipo">Equipo</a>
        <a href="../etapa.html" title="Información de la etapa">Etapa</a>
        <a href="../meteorologia.html" title="Información de la meteorología">Meteorología</a>
        <a href="../clasificaciones.php" title="Clasificaciones">Clasificaciones</a>
        <a href="../juegos.html" title="Juego de preguntas">Juegos</a>
        <a href="../ayuda.html" title="Ayuda del proyecto">Ayuda</a>
    </nav>
</header>

<!-- Herramientas -->
<div>
    <search aria-label="Buscador">
        <label for="busqueda">
            <img src="../multimedia/buscador.png" alt="icono lupa" width="16" height="16" />
        </label>
        <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar…" />
    </search>

    <a href="admin.php" title="Administración" aria-current="page">
        <img src="../multimedia/admin.png" alt="icono admin" width="16" height="16" />
        Admin
    </a>
</div>

<nav aria-label="migas">
    <ol>
        <li><a href="../index.html" title="Página principal">Inicio</a></li>
        <li>&gt;&gt;</li>
        <li>Admin</li>
    </ol>
</nav>

<main>
    <?= $contenidoMain ?>
</main>

<footer>
    <p>Jean Carlo Garzón Ramírez</p>
    <address>
        <a href="mailto:uo299742@uniovi.es">
            uo299742@uniovi.es
        </a>
    </address>
</footer>

</body>
</html>
