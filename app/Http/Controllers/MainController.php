<?php

namespace App\Http\Controllers;

use App\Models\empleado;
use App\Models\premio;
use App\Models\resultado;
use App\Models\Ganador;
use App\Models\GanadorAnterior;
use App\Support\IconoPremio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Support\Facades\Artisan;

class MainController extends Controller
{
    public function menu()
    {
        // \Log::info('Sesión actual:', session()->all());
        $isRaffleStarted = Ganador::count() > 0;
        return view('menu', ['isRaffleStarted' => $isRaffleStarted]);
    }

    public function index(){
        $empleados = empleado::orderBy('nombre')->get();

        // Obtener los números de premio que ya han sido asignados
        $premiosAsignados = resultado::pluck('n_premio')->toArray();

        // Obtener solo los premios que no han sido asignados
        $premiosDisponibles = premio::whereNotIn('numero_premio', $premiosAsignados)->get();
        
        $premios = $premiosDisponibles->where('pm', '<>', 1);
        $premiosMayores = $premiosDisponibles->where('pm', '=', 1);

        // Obtener los ganadores para la persistencia
        $ganadores = resultado::all();

        return view('rifa',  compact('empleados', 'premios', 'premiosMayores', 'ganadores'));
    }

    public function store(Request $request)
    {
        // Valida los datos
        $validated = $request->validate([
            'numero_emp' => 'required|string|max:255',
            'nombre' => 'required|string|max:255',
            'area' => 'required|string|max:255',
            'n_premio' => 'required|string|max:255',
            'premio' => 'required|string|max:255',
        ]);

        // Crea el registro en la tabla "resultados"
        $resultado = resultado::create($validated);

        // Devuelve una respuesta de éxito
        return response()->json([
            'success' => true,
            'data' => $resultado,
        ]);
    }

    public function admin()
    {
        return view('admin', ['resumen' => $this->conteos()]);
    }

    /** Cuántos registros tiene cada lista (para las tarjetas de Administrar datos). */
    private function conteos(): array
    {
        return [
            'empleados' => empleado::count(),
            'premios' => premio::count(),
            'anteriores' => GanadorAnterior::count(),
            'ganadores' => Ganador::count(),
        ];
    }

    public function resumenAdmin()
    {
        return response()->json($this->conteos());
    }

    public function listaGanadores()
    {
        $ganadores = Ganador::select('numero_emp', 'nombre', 'area', 'n_premio', 'premio', 'created_at')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(fn ($g, $i) => [
                'orden' => $i + 1,
                'numero_emp' => $g->numero_emp,
                'nombre' => $g->nombre,
                'area' => $g->area,
                'n_premio' => $g->n_premio,
                'premio' => $g->premio,
                'hora' => $g->created_at?->timezone('America/Mexico_City')->format('H:i'),
            ]);

        return response()->json($ganadores);
    }

    /**
     * Descarga los ganadores en CSV. El formato coincide con la carga de
     * "Ganadores anteriores", para restringirlos en la rifa del próximo año.
     */
    public function descargarGanadores()
    {
        $ganadores = Ganador::select('numero_emp', 'nombre', 'area', 'n_premio', 'premio')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $archivo = 'ganadores_rifa_' . now()->year . '.csv';

        return response()->streamDownload(function () use ($ganadores) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM: Excel respeta los acentos
            fputcsv($salida, ['numero_emp', 'nombre', 'area', 'n_premio', 'premio']);
            foreach ($ganadores as $g) {
                fputcsv($salida, [$g->numero_emp, $g->nombre, $g->area, $g->n_premio, $g->premio]);
            }
            fclose($salida);
        }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Vacía una sola lista: empleados, premios o ganadores anteriores. */
    public function vaciarLista(string $lista)
    {
        $listas = [
            'empleados' => [empleado::class, 'la lista de empleados'],
            'premios' => [premio::class, 'la lista de premios'],
            'anteriores' => [GanadorAnterior::class, 'la lista de ganadores anteriores'],
        ];
        if (!isset($listas[$lista])) {
            return $this->errorDetallado('Esa lista no existe.', [], 404);
        }
        [$modelo, $nombre] = $listas[$lista];

        try {
            $borrados = $modelo::query()->delete();
            return response()->json(['success' => true, 'status' => ucfirst($nombre) . " se vació ($borrados registros eliminados)."]);
        } catch (Throwable $e) {
            Log::error("Error al vaciar $nombre", ['error' => $e->getMessage()]);
            return $this->errorDetallado("Error al vaciar $nombre.", [$e->getMessage()], 500);
        }
    }

    public function listaEmpleados()
    {
        $ganadores = Ganador::pluck('numero_emp')->flip();
        $anteriores = GanadorAnterior::pluck('numero_emp')->flip();
        $empleados = empleado::select('numero_emp', 'nombre', 'area', 'direccion')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($e) => [
                'numero_emp' => $e->numero_emp,
                'nombre' => $e->nombre,
                'area' => $e->area,
                'direccion' => $e->direccion ?? '',
                'ganador' => $ganadores->has($e->numero_emp),
                'restringido' => $anteriores->has($e->numero_emp),
            ]);

        return response()->json($empleados);
    }

    public function listaPremios()
    {
        $asignados = Ganador::pluck('nombre', 'n_premio');
        $premios = premio::select('numero_premio', 'premio', 'pm', 'pdi')
            ->get()
            ->sortBy(fn ($p) => (int) $p->numero_premio)
            ->values()
            ->map(fn ($p) => [
                'numero_premio' => $p->numero_premio,
                'premio' => $p->premio,
                'icono' => IconoPremio::para($p->premio)['icono'],
                'categoria' => IconoPremio::para($p->premio)['categoria'],
                'ganador' => $asignados->get($p->numero_premio),
            ]);

        return response()->json($premios);
    }

    public function listaGanadoresAnteriores()
    {
        $empleados = empleado::pluck('nombre', 'numero_emp');
        $anteriores = GanadorAnterior::select('numero_emp', 'nombre')
            ->get()
            ->map(fn ($g) => [
                'numero_emp' => $g->numero_emp,
                'nombre' => $g->nombre ?: ($empleados->get($g->numero_emp) ?? ''),
                'en_empleados' => $empleados->has($g->numero_emp),
            ])
            ->sortBy('nombre')
            ->values();

        return response()->json($anteriores);
    }

    public function uploadGanadoresAnteriores(Request $request)
    {
        $request->validate(
            ['ganadores_anteriores_csv' => 'required|file|mimes:csv,txt'],
            $this->mensajesArchivo('ganadores_anteriores_csv', 'ganadores anteriores')
        );

        // La restricción se hace por número de empleado; el nombre es opcional y se aceptan
        // columnas extra (area, n_premio, premio) para poder usar el listado de ganadores tal cual
        $filas = $this->leerCsv($request->file('ganadores_anteriores_csv')->getRealPath(), range(1, 5), 'ganadores anteriores', 'numero_emp, nombre (opcional), area, n_premio, premio (opcionales, se ignoran)');
        if ($filas instanceof JsonResponse) {
            return $filas;
        }

        $errores = [];
        $vistos = [];
        foreach ($filas as [$linea, $d]) {
            $numero = $d[0];
            $nombre = $d[1] ?? '';
            if ($numero === '' || strtoupper($numero) === 'S/N') {
                $errores[] = "Línea $linea: falta el número de empleado (es el dato que se usa para excluirlo de la rifa).";
            } elseif (mb_strlen($numero) > 20) {
                $errores[] = "Línea $linea: el número de empleado excede 20 caracteres.";
            } elseif (isset($vistos[$numero])) {
                $errores[] = "Línea $linea: el número de empleado $numero está repetido (ya aparece en la línea {$vistos[$numero]}).";
            } else {
                $vistos[$numero] = $linea;
            }
            if (mb_strlen($nombre) > 100) {
                $errores[] = "Línea $linea: el nombre excede 100 caracteres.";
            }
        }
        if ($errores) {
            return $this->errorDetallado('El archivo de ganadores anteriores tiene errores; no se cargó nada.', $errores);
        }

        $registros = array_map(fn ($f) => [
            'numero_emp' => $f[1][0],
            'nombre' => ($f[1][1] ?? '') === '' ? null : $f[1][1],
        ], $filas);

        return $this->reemplazarTabla(GanadorAnterior::class, $registros, 'ganadores anteriores');
    }

    public function uploadEmpleados(Request $request)
    {
        $request->validate(
            ['empleados_csv' => 'required|file|mimes:csv,txt'],
            $this->mensajesArchivo('empleados_csv', 'empleados')
        );

        // La 4.ª columna (dirección) es opcional y solo informativa
        $filas = $this->leerCsv($request->file('empleados_csv')->getRealPath(), [3, 4], 'empleados', 'numero_emp, nombre, area, direccion (opcional)');
        if ($filas instanceof JsonResponse) {
            return $filas;
        }

        $errores = [];
        $vistos = [];
        foreach ($filas as [$linea, $d]) {
            [$numero, $nombre, $area] = $d;
            $direccion = $d[3] ?? '';
            if ($nombre === '') {
                $errores[] = "Línea $linea: el nombre está vacío.";
            } elseif (mb_strlen($nombre) > 100) {
                $errores[] = "Línea $linea: el nombre excede 100 caracteres.";
            }
            if ($area === '') {
                $errores[] = "Línea $linea: el área está vacía.";
            } elseif (mb_strlen($area) > 200) {
                $errores[] = "Línea $linea: el área excede 200 caracteres.";
            }
            if (mb_strlen($direccion) > 200) {
                $errores[] = "Línea $linea: la dirección excede 200 caracteres.";
            }
            if (mb_strlen($numero) > 20) {
                $errores[] = "Línea $linea: el número de empleado excede 20 caracteres.";
            }
            if ($numero !== '' && strtoupper($numero) !== 'S/N') {
                if (isset($vistos[$numero])) {
                    $errores[] = "Línea $linea: el número de empleado $numero está repetido (ya aparece en la línea {$vistos[$numero]}).";
                } else {
                    $vistos[$numero] = $linea;
                }
            }
        }
        if ($errores) {
            return $this->errorDetallado('El archivo de empleados tiene errores; no se cargó nada.', $errores);
        }

        $registros = array_map(fn ($f) => [
            'numero_emp' => $f[1][0] === '' ? 'S/N' : $f[1][0],
            'nombre' => $f[1][1],
            'area' => $f[1][2],
            'direccion' => ($f[1][3] ?? '') === '' ? null : $f[1][3],
        ], $filas);

        return $this->reemplazarTabla(empleado::class, $registros, 'empleados');
    }

    public function uploadPremios(Request $request)
    {
        $request->validate(
            ['prizes_csv' => 'required|file|mimes:csv,txt'],
            $this->mensajesArchivo('prizes_csv', 'premios')
        );

        $filas = $this->leerCsv($request->file('prizes_csv')->getRealPath(), 4, 'premios', 'numero_premio, premio, pm, pdi');
        if ($filas instanceof JsonResponse) {
            return $filas;
        }

        $errores = [];
        $vistos = [];
        foreach ($filas as [$linea, $d]) {
            [$numero, $premio, $pm, $pdi] = $d;
            if ($numero === '') {
                $errores[] = "Línea $linea: el número de premio está vacío.";
            } elseif (mb_strlen($numero) > 5) {
                $errores[] = "Línea $linea: el número de premio \"$numero\" excede 5 caracteres.";
            } elseif (isset($vistos[$numero])) {
                $errores[] = "Línea $linea: el número de premio $numero está repetido (ya aparece en la línea {$vistos[$numero]}).";
            } else {
                $vistos[$numero] = $linea;
            }
            if ($premio === '') {
                $errores[] = "Línea $linea: el nombre del premio está vacío.";
            } elseif (mb_strlen($premio) > 150) {
                $errores[] = "Línea $linea: el nombre del premio excede 150 caracteres.";
            }
            foreach (['pm' => $pm, 'pdi' => $pdi] as $campo => $valor) {
                if (!in_array($valor, ['0', '1', ''], true)) {
                    $errores[] = "Línea $linea: la columna $campo vale \"$valor\"; solo se acepta 0 o 1.";
                }
            }
        }
        if ($errores) {
            return $this->errorDetallado('El archivo de premios tiene errores; no se cargó nada.', $errores);
        }

        $registros = array_map(fn ($f) => [
            'numero_premio' => $f[1][0],
            'premio' => $f[1][1],
            'pm' => $f[1][2] === '1',
            'pdi' => $f[1][3] === '1',
        ], $filas);

        return $this->reemplazarTabla(premio::class, $registros, 'premios');
    }

    /** Mensajes en español para la validación del archivo subido. */
    private function mensajesArchivo(string $campo, string $tipo): array
    {
        return [
            "$campo.required" => "Selecciona un archivo CSV de $tipo.",
            "$campo.file" => "El archivo de $tipo no se pudo subir.",
            "$campo.uploaded" => "El archivo de $tipo no se pudo subir; puede exceder el tamaño permitido.",
            "$campo.mimes" => "El archivo de $tipo debe ser un CSV (.csv).",
        ];
    }

    /**
     * Lee un CSV (omitiendo el encabezado y las líneas vacías) y devuelve
     * [[número de línea, [columnas...]], ...], o una respuesta de error detallada.
     *
     * @param int|int[] $columnas cantidad de columnas aceptada (o lista de cantidades válidas)
     */
    private function leerCsv(string $ruta, int|array $columnas, string $tipo, string $formato)
    {
        $permitidas = (array) $columnas;
        $esperadas = count($permitidas) > 2 && max($permitidas) - min($permitidas) === count($permitidas) - 1
            ? 'de ' . min($permitidas) . ' a ' . max($permitidas)
            : implode(' o ', $permitidas);

        $archivo = @fopen($ruta, 'r');
        if ($archivo === false) {
            return $this->errorDetallado("No se pudo abrir el archivo de $tipo.", [], 500);
        }

        $encabezado = fgetcsv($archivo, 0, ',');
        if ($encabezado === false) {
            fclose($archivo);
            return $this->errorDetallado("El archivo de $tipo está vacío.", ["Formato esperado: $formato"]);
        }

        $filas = [];
        $errores = [];
        $linea = 1;
        while (($datos = fgetcsv($archivo, 0, ',')) !== false) {
            $linea++;
            if (count($datos) === 1 && trim((string) $datos[0]) === '') {
                continue; // línea vacía
            }
            if (!in_array(count($datos), $permitidas, true)) {
                $errores[] = "Línea $linea: tiene " . count($datos) . " columnas y se esperaban $esperadas ($formato).";
                continue;
            }
            // Acepta archivos guardados desde Excel en ANSI/Windows-1252
            $datos = array_map(function ($v) {
                $v = trim((string) $v);
                return mb_check_encoding($v, 'UTF-8') ? $v : mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
            }, $datos);
            $filas[] = [$linea, $datos];
        }
        fclose($archivo);

        if ($errores) {
            return $this->errorDetallado("El archivo de $tipo tiene un formato incorrecto; no se cargó nada.", $errores);
        }
        if (!$filas) {
            return $this->errorDetallado("El archivo de $tipo no contiene registros (solo el encabezado).", ["Formato esperado: $formato"]);
        }

        return $filas;
    }

    /** Sustituye todo el contenido de la tabla; si algo falla, se conserva lo anterior. */
    private function reemplazarTabla(string $modelo, array $registros, string $tipo): JsonResponse
    {
        try {
            $ahora = now();
            $registros = array_map(fn ($r) => $r + ['created_at' => $ahora, 'updated_at' => $ahora], $registros);

            DB::transaction(function () use ($modelo, $registros) {
                $modelo::query()->delete();
                foreach (array_chunk($registros, 500) as $bloque) {
                    $modelo::insert($bloque);
                }
            });

            return response()->json([
                'success' => true,
                'status' => '¡' . ucfirst($tipo) . ' cargados con éxito! (' . count($registros) . ' registros)',
            ]);
        } catch (QueryException $e) {
            Log::error("Error al guardar $tipo", ['error' => $e->getMessage()]);
            return $this->errorDetallado(
                "Error de base de datos al guardar los $tipo; se conservaron los datos anteriores.",
                [$e->errorInfo[2] ?? $e->getMessage()],
                500
            );
        } catch (Throwable $e) {
            Log::error("Error al guardar $tipo", ['error' => $e->getMessage()]);
            return $this->errorDetallado("Error inesperado al guardar los $tipo.", [$e->getMessage()], 500);
        }
    }

    /** Respuesta de error con título y lista de detalles (máximo 8 visibles). */
    private function errorDetallado(string $titulo, array $detalles = [], int $codigo = 422): JsonResponse
    {
        $max = 8;
        if (count($detalles) > $max) {
            $resto = count($detalles) - $max;
            $detalles = array_slice($detalles, 0, $max);
            $detalles[] = "… y $resto error(es) más.";
        }

        return response()->json([
            'success' => false,
            'status' => $titulo,
            'detalles' => array_values($detalles),
        ], $codigo);
    }

    public function resetSystem()
    {
        try {
            Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
            return response()->json(['success' => true, 'status' => '¡Sistema reiniciado con éxito!']);
        } catch (Throwable $e) {
            Log::error('Error al reiniciar el sistema', ['error' => $e->getMessage()]);
            return $this->errorDetallado('Error al reiniciar el sistema.', [$e->getMessage()], 500);
        }
    }

    public function resetGanadores()
    {
        try {
            Ganador::truncate();
            return response()->json(['success' => true, 'status' => '¡Ganadores reiniciados con éxito!']);
        } catch (Throwable $e) {
            Log::error('Error al reiniciar los ganadores', ['error' => $e->getMessage()]);
            return $this->errorDetallado('Error al reiniciar los ganadores.', [$e->getMessage()], 500);
        }
    }

    /** Números de empleado que no pueden ganar: ya ganaron esta rifa o ganaron en una anterior. */
    private function numerosExcluidos(): array
    {
        return Ganador::pluck('numero_emp')
            ->merge(GanadorAnterior::pluck('numero_emp'))
            ->unique()
            ->values()
            ->all();
    }

    /** Resumen para la pantalla de inicio de la rifa. */
    public function estadoRifa()
    {
        $premiosUsados = Ganador::where('n_premio', '<>', 'EXTRA')->pluck('n_premio');

        $premiosTotal = premio::count();
        $premiosDisponibles = premio::whereNotIn('numero_premio', $premiosUsados)->count();

        return response()->json([
            'premios_total' => $premiosTotal,
            'premios_disponibles' => $premiosDisponibles,
            'premios_entregados' => $premiosTotal - $premiosDisponibles,
            'participantes_total' => empleado::count(),
            'participantes_disponibles' => empleado::whereNotIn('numero_emp', $this->numerosExcluidos())->count(),
            'participantes_restringidos' => empleado::whereIn('numero_emp', GanadorAnterior::pluck('numero_emp'))->count(),
            'ganadores' => Ganador::count(),
        ]);
    }

    public function getPremiosDisponibles()
    {
        $premiosUsados = Ganador::pluck('n_premio')->toArray();
        return Premio::select('id', 'numero_premio', 'premio', 'pm', 'pdi')
            ->whereNotIn('numero_premio', $premiosUsados)
            ->get();
    }

    /** Todos los premios con su estado, para el tablero del selector de premios. */
    public function getPremiosTablero()
    {
        $entregados = Ganador::where('n_premio', '<>', 'EXTRA')->pluck('n_premio')->flip();

        return premio::select('id', 'numero_premio', 'premio', 'pm', 'pdi')
            ->get()
            ->sortBy(fn ($p) => (int) $p->numero_premio)
            ->values()
            ->map(fn ($p) => [
                'id' => $p->id,
                'numero' => $p->numero_premio,
                'premio' => $p->premio,
                'mayor' => (bool) $p->pm,
                'icono' => IconoPremio::para($p->premio)['icono'],
                'entregado' => $entregados->has($p->numero_premio),
            ]);
    }

    public function getEmpleadosDisponibles()
    {
        return Empleado::select('id', 'numero_emp', 'nombre', 'area')
            ->whereNotIn('numero_emp', $this->numerosExcluidos())
            ->get();
    }

    public function registrarGanador(Request $request)
    {
        $request->validate([
            'numero_emp' => 'required|string',
            'nombre' => 'required|string',
            'area' => 'required|string',
            'n_premio' => 'required|string',
            'premio' => 'required|string',
        ]);

        if (GanadorAnterior::where('numero_emp', $request->numero_emp)->exists()) {
            return response()->json([
                'success' => false,
                'status' => "El empleado {$request->numero_emp} ganó en una rifa anterior y no puede participar.",
            ], 422);
        }

        // Evita registros dobles (doble clic, dos pantallas abiertas…)
        if (Ganador::where('numero_emp', $request->numero_emp)->exists()) {
            return response()->json([
                'success' => false,
                'status' => "El empleado {$request->numero_emp} ya ganó en esta rifa.",
            ], 422);
        }
        if ($request->n_premio !== 'EXTRA' && Ganador::where('n_premio', $request->n_premio)->exists()) {
            return response()->json([
                'success' => false,
                'status' => "El premio #{$request->n_premio} ya fue entregado.",
            ], 422);
        }

        Ganador::create($request->only(['numero_emp', 'nombre', 'area', 'n_premio', 'premio']));

        return response()->json(['success' => true]);
    }

    public function getGanadores()
    {
        $ganadores = Ganador::select('nombre', 'area', 'n_premio', 'premio')
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn ($g) => [
                'nombre' => $g->nombre,
                'area' => $g->area,
                'n_premio' => $g->n_premio,
                'premio' => $g->premio,
                'icono' => $g->n_premio === 'EXTRA' ? 'bi-star-fill' : IconoPremio::para($g->premio)['icono'],
            ]);
        return response()->json($ganadores);
    }

    /** Vista previa del icono que recibirá un premio según su nombre. */
    public function iconoPremio(Request $request)
    {
        return response()->json(IconoPremio::para(mb_substr((string) $request->query('nombre', ''), 0, 150)));
    }

    /** Agrega un premio suelto durante la rifa (sin reemplazar la lista). */
    public function agregarPremio(Request $request)
    {
        $nombre = trim((string) $request->input('premio', ''));
        $numero = trim((string) $request->input('numero', ''));

        $errores = [];
        if ($nombre === '') {
            $errores[] = 'Escribe el nombre del premio.';
        } elseif (mb_strlen($nombre) > 150) {
            $errores[] = 'El nombre del premio excede 150 caracteres.';
        }
        if ($numero !== '' && mb_strlen($numero) > 5) {
            $errores[] = 'El número de premio excede 5 caracteres.';
        } elseif ($numero !== '' && premio::where('numero_premio', $numero)->exists()) {
            $errores[] = "Ya existe un premio con el número $numero.";
        }
        if ($errores) {
            return response()->json(['success' => false, 'status' => implode(' ', $errores)], 422);
        }

        if ($numero === '') {
            $numero = (string) (premio::pluck('numero_premio')->map(fn ($n) => (int) $n)->max() + 1);
        }

        $nuevo = premio::create([
            'numero_premio' => $numero,
            'premio' => $nombre,
            'pm' => $request->boolean('mayor'),
            'pdi' => false,
        ]);

        return response()->json([
            'success' => true,
            'status' => "Se agregó el premio #$numero: $nombre.",
            'premio' => ['id' => $nuevo->id, 'numero' => $numero, 'premio' => $nombre],
        ]);
    }

    public function sorteoExtraoficial(Request $request)
    {
        $request->validate([
            'premio' => 'required|string|max:255',
        ]);

        // Obtener empleados que NO hayan ganado aún
        // ni los de rifas anteriores
        $empleadosDisponibles = Empleado::whereNotIn('numero_emp', $this->numerosExcluidos())->get();

        if ($empleadosDisponibles->isEmpty()) {
            return response()->json(['error' => 'No hay empleados disponibles para sorteo.'], 400);
        }

        // Seleccionar uno al azar
        $ganador = $empleadosDisponibles->random();

        // Guardar en la misma tabla de ganadores
        Ganador::create([
            'numero_emp' => $ganador->numero_emp,
            'nombre' => $ganador->nombre,
            'area' => $ganador->area,
            'n_premio' => 'EXTRA', // o puedes usar null si el campo lo permite
            'premio' => $request->premio,
        ]);

        return response()->json([
            'success' => true,
            'ganador' => [
                'nombre' => $ganador->nombre,
                'area' => $ganador->area,
                'premio' => $request->premio,
                'n_premio' => 'EXTRA'
            ]
        ]);
    }
}
