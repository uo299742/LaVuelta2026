<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Credenciales y nombre de la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        // Necesario para que MySQLi informe de los errores mediante excepciones
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . DIRECTORY_SEPARATOR . "scripts-SQL" . DIRECTORY_SEPARATOR . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* TODO: Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al crear la base de datos: " . $conexion->error);
            }
            do {
                if ($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());
            return "Base de datos creada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error al crear la base de datos (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al borrar la base de datos: " . $conexion->error);
            }
            do {
                if ($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());
            return "Base de datos borrada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error al borrar la base de datos (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */ 
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $sql = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            if (!$conexion->multi_query($sql)) {
                throw new Exception("Error al reinicializar la base de datos: " . $conexion->error);
            }
            do {
                if ($resultado = $conexion->store_result()) {
                    $resultado->free();
                }
            } while ($conexion->more_results() && $conexion->next_result());
            return "Base de datos reinicializada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error al reinicializar la base de datos (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* TODO: Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null;
        $archivo = null;
        $declaracion = null;
        try {
            $conexion = $this->conectarBaseDatos();
            $sql = $this->leerScriptSQL("insertarEtapa.sql");
            $declaracion = $conexion->prepare($sql);
            if (!$declaracion) {
                throw new Exception("No se pudo preparar la inserción de etapas: " . $conexion->error);
            }

            $ruta = __DIR__ . DIRECTORY_SEPARATOR . "etapas.csv";
            $archivo = fopen($ruta, "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir '$ruta'.");
            }

            fgetcsv($archivo, 0, ";"); // Cabecera
            $contador = 0;
            while (($fila = fgetcsv($archivo, 0, ";")) !== false) {
                if (count($fila) < 5) {
                    continue;
                }
                $etapa = (int) $fila[0];
                $fecha = $fila[1];
                $salida = $fila[2];
                $llegada = $fila[3];
                $kilometros = (float) str_replace([' km', ','], ['', '.'], $fila[4]);
                $declaracion->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);
                $declaracion->execute();
                $contador++;
            }
            return "Se cargaron $contador etapas desde el CSV.";
        } catch (mysqli_sql_exception $e) {
            return "Error al cargar etapas CSV (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar etapas CSV: " . $e->getMessage();
        } finally {
            if ($declaracion instanceof mysqli_stmt) {
                $declaracion->close();
            }
            if (is_resource($archivo)) {
                fclose($archivo);
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $ruta = dirname(__DIR__) . DIRECTORY_SEPARATOR . "js" . DIRECTORY_SEPARATOR . "lavuelta.json";
            $contenido = file_get_contents($ruta);
            if ($contenido === false) {
                throw new Exception("No se pudo leer '$ruta'.");
            }
            // Se convierte el JSON en un objeto PHP
            $datos = json_decode($contenido);
            if ($datos == null || !isset($datos->equipos)) {
                throw new Exception("El archivo JSON no contiene la estructura esperada.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $sentenciaCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));

            $equiposCargados = 0;
            $corredoresCargados = 0;
            foreach ($datos->equipos as $indice => $equipo) {
                $idEquipo = $indice + 1;
                $codigo = $equipo->codigo_uci;
                $nombre = $equipo->nombre;
                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigo, $nombre);
                $sentenciaEquipo->execute();
                $equiposCargados++;

                foreach ($equipo->corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $nombreCorredor = $corredor->nombre . " " . $corredor->apellidos;
                    $nacionalidad = $corredor->nacionalidad_codigo;
                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombreCorredor, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $corredoresCargados++;
                }
            }
            return "Se cargaron $equiposCargados equipos y $corredoresCargados corredores desde el JSON.";
        } catch (mysqli_sql_exception $e) {
            return "Error al cargar equipos y corredores JSON (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar equipos y corredores JSON: " . $e->getMessage();
        } finally {
            if ($sentenciaCorredor instanceof mysqli_stmt) {
                $sentenciaCorredor->close();
            }
            if ($sentenciaEquipo instanceof mysqli_stmt) {
                $sentenciaEquipo->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO: Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $declaracion = null;
        try {
            $ruta = __DIR__ . DIRECTORY_SEPARATOR . "abandonos.xml";
            if (!file_exists($ruta)) {
                throw new Exception("No se encuentra '$ruta'.");
            }
            // Obtiene el archivo XML como un string
            $datos = file_get_contents($ruta);
            if ($datos == null) {
                throw new Exception("No se pudo leer el archivo XML de abandonos.");
            }
            // Se convierte el string en un objeto XML
            $xml = new SimpleXMLElement($datos);

            $conexion = $this->conectarBaseDatos();
            $declaracion = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));
            $contador = 0;
            foreach ($xml->etapa as $etapaXml) {
                $etapa = (int) $etapaXml['numero'];
                foreach ($etapaXml->abandono as $abandonoXml) {
                    $dorsal = (int) $abandonoXml['dorsal'];
                    $motivo = trim((string) $abandonoXml);
                    $declaracion->bind_param("iis", $dorsal, $etapa, $motivo);
                    $declaracion->execute();
                    $contador++;
                }
            }
            return "Se cargaron $contador abandonos desde el XML.";
        } catch (mysqli_sql_exception $e) {
            return "Error al cargar abandonos XML (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar abandonos XML: " . $e->getMessage();
        } finally {
            if ($declaracion instanceof mysqli_stmt) {
                $declaracion->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* TODO */
    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $ruta = __DIR__ . DIRECTORY_SEPARATOR . "etapa21.csv";
            $archivo = fopen($ruta, "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir '$ruta'.");
            }

            try {
                fgetcsv($archivo, 0, ";");
                $corredores = [];
                while (($fila = fgetcsv($archivo, 0, ";")) !== false) {
                    if (count($fila) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor(
                        $fila[0], $fila[1], $fila[2], $fila[3],
                        $fila[4], $fila[5], $fila[6], $fila[7]
                    );
                }
                return $corredores;
            } finally {
                fclose($archivo);
            }
        }

        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* TODO: Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(600);
        $conexion = null;
        $declaracion = null;
        try {
            if ($etapa < 1 || $etapa > 21) {
                throw new Exception("El número de etapa debe estar entre 1 y 21.");
            }

            $conexion = $this->conectarBaseDatos();
            $conexion->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));
            $sql = $this->leerScriptSQL("insertarClasificacionEtapa.sql");
            $declaracion = $conexion->prepare($sql);

            $clasificados = 0;
            for ($numero = 1; $numero <= $etapa; $numero++) {
                foreach ($this->descargarDatosEtapa($numero) as $corredor) {
                    $puesto = (int) $corredor->puesto;
                    $dorsal = (int) $corredor->dorsal;
                    if ($puesto <= 0 || $dorsal <= 0) {
                        continue;
                    }

                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $declaracion->bind_param(
                        "iiiiii",
                        $numero,
                        $dorsal,
                        $puesto,
                        $tiempo,
                        $bonificacion,
                        $penalizacion
                    );
                    $declaracion->execute();
                    $clasificados++;
                }
            }

            return "Se cargaron $clasificados resultados hasta la etapa $etapa.";
        } catch (mysqli_sql_exception $e) {
            return "Error al cargar las clasificaciones (error MySQL): " . $e->getMessage();
        } catch (Exception $e) {
            return "Error al cargar las clasificaciones: " . $e->getMessage();
        } finally {
            if ($declaracion instanceof mysqli_stmt) {
                $declaracion->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }
    
    /* Abre una única conexión, detecta cual es la última etapa cargada y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $fila = $resultado->fetch_assoc();
            $etapaActual = $fila['ultima'] !== null ? (int) $fila['ultima'] : 0;

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (Exception $e) {
            throw new Exception("No se pudieron obtener las clasificaciones: " . $e->getMessage());
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sql = $this->leerScriptSQL("consultarInfoEtapa.sql");
        $declaracion = $conexion->prepare($sql);
        $declaracion->bind_param("i", $etapa);
        $declaracion->execute();
        $resultado = $declaracion->get_result();
        $fila = $resultado->fetch_assoc();
        $resultado->free();
        $declaracion->close();

        if (!$fila) {
            return '';
        }

        $fecha = DateTime::createFromFormat("Y-m-d", $fila['fecha']);
        $fechaTexto = $fecha ? $fecha->format("d/m/Y") : $fila['fecha'];
        return $fila['salida'] . " > " . $fila['llegada'] . " - " . $fechaTexto;
    }

    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionEtapa.sql");
        $declaracion = $conexion->prepare($sql);
        $declaracion->bind_param("i", $etapa);
        $declaracion->execute();
        $resultado = $declaracion->get_result();

        $clasificacion = [];
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => (int) $fila['posicion'],
                'dorsal'       => (int) $fila['dorsal'],
                'ciclista'     => $fila['ciclista'],
                'nacionalidad' => $fila['nacionalidad'],
                'equipo'       => $fila['equipo'],
                'tiempo'       => $fila['tiempo']
            ];
        }
        $resultado->free();
        $declaracion->close();

        return $clasificacion;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa (descarta a quien ya ha abandonado) */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionGeneral.sql");
        $declaracion = $conexion->prepare($sql);
        $declaracion->bind_param("ii", $hastaEtapa, $hastaEtapa);
        $declaracion->execute();
        $resultado = $declaracion->get_result();

        $clasificacion = [];
        $posicion = 0;
        while ($fila = $resultado->fetch_assoc()) {
            $posicion++;
            $clasificacion[] = [
                'posicion'     => $posicion,
                'dorsal'       => (int) $fila['dorsal'],
                'ciclista'     => $fila['ciclista'],
                'nacionalidad' => $fila['nacionalidad'],
                'equipo'       => $fila['equipo'],
                'tiempo'       => $fila['tiempo_total']
            ];
        }
        $resultado->free();
        $declaracion->close();

        return $clasificacion;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sql = $this->leerScriptSQL("consultarClasificacionEquipos.sql");
        $declaracion = $conexion->prepare($sql);
        $declaracion->bind_param("i", $hastaEtapa);
        $declaracion->execute();
        $resultado = $declaracion->get_result();

        /* La consulta ya viene ordenada por etapa, equipo y tiempo ascendente */
        $tiemposPorEtapaEquipo = [];
        $infoEquipo = [];
        while ($fila = $resultado->fetch_assoc()) {
            $etapa = (int) $fila['etapa'];
            $idEquipo = (int) $fila['id_equipo'];
            $tiemposPorEtapaEquipo[$etapa][$idEquipo][] = (int) $fila['tiempo_segundos'];
            $infoEquipo[$idEquipo] = [
                'codigo_uci' => $fila['codigo_uci'],
                'equipo'     => $fila['equipo']
            ];
        }
        $resultado->free();
        $declaracion->close();

        $totalPorEquipo = [];
        foreach ($tiemposPorEtapaEquipo as $equiposDeEtapa) {
            foreach ($equiposDeEtapa as $idEquipo => $tiempos) {
                $tresMejores = array_slice($tiempos, 0, 3);
                $totalPorEquipo[$idEquipo] = ($totalPorEquipo[$idEquipo] ?? 0) + array_sum($tresMejores);
            }
        }
        asort($totalPorEquipo);

        $clasificacion = [];
        $posicion = 0;
        foreach ($totalPorEquipo as $idEquipo => $totalSegundos) {
            $posicion++;
            $clasificacion[] = [
                'posicion'   => $posicion,
                'codigo_uci' => $infoEquipo[$idEquipo]['codigo_uci'],
                'equipo'     => $infoEquipo[$idEquipo]['equipo'],
                'tiempo'     => $this->segundosATiempo($totalSegundos)
            ];
        }

        return $clasificacion;
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

    /* Convierte segundos enteros a texto "HH:MM:SS" (admite más de 24h, al contrario que SEC_TO_TIME) */
    private function segundosATiempo(int $segundos): string
    {
        $horas = intdiv($segundos, 3600);
        $minutos = intdiv($segundos % 3600, 60);
        $segs = $segundos % 60;
        return sprintf('%02d:%02d:%02d', $horas, $minutos, $segs);
    }

} // Fin de la clase GestorBaseDatos
