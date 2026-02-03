<?php

namespace App\Http\Controllers;

use App\Models\Gasto;
use App\Models\Tipo;
use App\Models\Presupuesto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GastoController extends Controller
{
    // ============ TIPOS ============

    // GET /api/tipos - Listar todos los tipos
    public function listarTipos()
    {
        $tipos = Tipo::all();
        return response()->json($tipos);
    }

    // POST /api/tipos - Crear tipo nuevo (si el usuario manda "otros" desde el form)
    public function crearTipo(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255|unique:tipos,nombre',
            'color' => 'nullable|string|max:7', // ej: "#ff0000"
        ]);

        $tipo = Tipo::create($data);

        return response()->json($tipo, 201);
    }

    // ============ PRESUPUESTOS ============

    // GET /api/presupuestos - Listar presupuestos del usuario autenticado
    public function indexPresupuestos(Request $request)
    {
        $presupuestos = Presupuesto::where('usuario_id', $request->user()->id)
            ->withCount('gastos')
            ->withSum('gastos', 'monto')
            ->orderBy('created_at', 'desc')
            ->get();

        // Agregar cálculos adicionales a cada presupuesto
        $presupuestos->each(function ($presupuesto) {
            $totalGastado = $presupuesto->gastos_sum_monto ?? 0;
            $presupuesto->total_gastado = $totalGastado;
            $presupuesto->saldo_restante = $presupuesto->monto_total - $totalGastado;
            $presupuesto->porcentaje_utilizado = $presupuesto->monto_total > 0 
                ? round(($totalGastado / $presupuesto->monto_total) * 100, 2) 
                : 0;
        });

        return response()->json($presupuestos);
    }

    // POST /api/presupuestos - Crear presupuesto
    public function storePresupuesto(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'monto_total' => 'required|numeric|min:0',
            'moneda' => 'nullable|string|max:3',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $data['usuario_id'] = $request->user()->id;

        $presupuesto = Presupuesto::create($data);

        return response()->json($presupuesto, 201);
    }

    // GET /api/presupuestos/{id} - Ver un presupuesto con detalle de gastos
    public function showPresupuesto(Request $request, $id)
    {
        $presupuesto = Presupuesto::where('usuario_id', $request->user()->id)
            ->with(['gastos.tipo']) // Cargar gastos con sus tipos
            ->withCount('gastos')
            ->withSum('gastos', 'monto')
            ->findOrFail($id);

        // Agregar cálculos
        $totalGastado = $presupuesto->gastos_sum_monto ?? 0;
        $presupuesto->total_gastado = $totalGastado;
        $presupuesto->saldo_restante = $presupuesto->monto_total - $totalGastado;
        $presupuesto->porcentaje_utilizado = $presupuesto->monto_total > 0 
            ? round(($totalGastado / $presupuesto->monto_total) * 100, 2) 
            : 0;

        // Gastos agrupados por tipo
        $gastosPorTipo = $presupuesto->gastos->groupBy('tipo.nombre')->map(function ($gastos) {
            return [
                'cantidad' => $gastos->count(),
                'total' => $gastos->sum('monto'),
            ];
        });

        $presupuesto->gastos_por_tipo = $gastosPorTipo;

        return response()->json($presupuesto);
    }

    // PUT/PATCH /api/presupuestos/{id} - Actualizar presupuesto
    public function updatePresupuesto(Request $request, $id)
    {
        $presupuesto = Presupuesto::where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        $data = $request->validate([
            'nombre' => 'sometimes|string|max:255',
            'monto_total' => 'sometimes|numeric|min:0',
            'moneda' => 'sometimes|string|max:3',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $presupuesto->update($data);

        return response()->json($presupuesto);
    }

    // DELETE /api/presupuestos/{id} - Eliminar presupuesto
    public function destroyPresupuesto(Request $request, $id)
    {
        $presupuesto = Presupuesto::where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        $presupuesto->delete();

        return response()->json(['message' => 'Presupuesto eliminado'], 200);
    }

    // ============ GASTOS ============

    // GET /api/gastos - Listar gastos del usuario (filtrar opcionalmente por presupuesto)
    public function indexGastos(Request $request)
    {
        $query = Gasto::with(['tipo', 'presupuesto'])
            ->where('usuario_id', $request->user()->id);

        // Filtro opcional por presupuesto_id
        if ($request->has('presupuesto_id')) {
            $query->where('presupuesto_id', $request->presupuesto_id);
        }

        $gastos = $query->orderBy('fecha', 'desc')->get();

        return response()->json($gastos);
    }

    // POST /api/gastos - Crear gasto (asociado opcionalmente a un presupuesto)
    public function storeGasto(Request $request)
    {
        $data = $request->validate([
            'presupuesto_id' => 'nullable|exists:presupuestos,id',
            'tipo_id' => 'nullable|exists:tipos,id',
            'tipo_nombre' => 'nullable|string|max:255',
            'monto' => 'required|numeric|min:0',
            'moneda' => 'nullable|string|max:3',
            'fecha' => 'required|date',
            'descripcion' => 'nullable|string|max:500',
            'lugar' => 'nullable|string|max:255',
            'pagado' => 'nullable|boolean',
        ]);

        // Verificar que el presupuesto pertenezca al usuario
        if (!empty($data['presupuesto_id'])) {
            $presupuesto = Presupuesto::where('id', $data['presupuesto_id'])
                ->where('usuario_id', $request->user()->id)
                ->first();

            if (!$presupuesto) {
                return response()->json([
                    'message' => 'El presupuesto no existe o no te pertenece'
                ], 403);
            }

            // Verificar que no se exceda el presupuesto (opcional)
            $totalGastado = $presupuesto->gastos()->sum('monto');
            $nuevoTotal = $totalGastado + $data['monto'];

            if ($nuevoTotal > $presupuesto->monto_total) {
                return response()->json([
                    'message' => 'Este gasto excede el presupuesto disponible',
                    'presupuesto_total' => $presupuesto->monto_total,
                    'gastado_actual' => $totalGastado,
                    'saldo_disponible' => $presupuesto->monto_total - $totalGastado,
                    'monto_solicitado' => $data['monto']
                ], 422);
            }
        }

        // Lógica: si tipo_id es null pero viene tipo_nombre, crear el tipo
        if (empty($data['tipo_id']) && !empty($data['tipo_nombre'])) {
            $tipo = Tipo::firstOrCreate(
                ['nombre' => $data['tipo_nombre']],
                ['color' => null]
            );
            $data['tipo_id'] = $tipo->id;
        }

        // Si aún no hay tipo_id, error
        if (empty($data['tipo_id'])) {
            return response()->json([
                'message' => 'Debes seleccionar o crear un tipo'
            ], 422);
        }

        $data['usuario_id'] = $request->user()->id;

        // Quitar tipo_nombre antes de crear (no es columna)
        unset($data['tipo_nombre']);

        $gasto = Gasto::create($data);

        // Cargar relaciones para devolver en respuesta
        $gasto->load(['tipo', 'presupuesto']);

        return response()->json($gasto, 201);
    }

    // GET /api/gastos/{id} - Ver un gasto
    public function showGasto(Request $request, $id)
    {
        $gasto = Gasto::with(['tipo', 'presupuesto'])
            ->where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($gasto);
    }

    // PUT/PATCH /api/gastos/{id} - Actualizar gasto
    public function updateGasto(Request $request, $id)
    {
        $gasto = Gasto::where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        $data = $request->validate([
            'presupuesto_id' => 'nullable|exists:presupuestos,id',
            'tipo_id' => 'sometimes|exists:tipos,id',
            'tipo_nombre' => 'nullable|string|max:255',
            'monto' => 'sometimes|numeric|min:0',
            'moneda' => 'sometimes|string|max:3',
            'fecha' => 'sometimes|date',
            'descripcion' => 'nullable|string|max:500',
            'lugar' => 'nullable|string|max:255',
            'pagado' => 'nullable|boolean',
        ]);

        // Verificar presupuesto si se está cambiando
        if (isset($data['presupuesto_id']) && !empty($data['presupuesto_id'])) {
            $presupuesto = Presupuesto::where('id', $data['presupuesto_id'])
                ->where('usuario_id', $request->user()->id)
                ->first();

            if (!$presupuesto) {
                return response()->json([
                    'message' => 'El presupuesto no existe o no te pertenece'
                ], 403);
            }
        }

        // Igual lógica de auto-crear tipo si viene tipo_nombre
        if (empty($data['tipo_id']) && !empty($data['tipo_nombre'])) {
            $tipo = Tipo::firstOrCreate(
                ['nombre' => $data['tipo_nombre']],
                ['color' => null]
            );
            $data['tipo_id'] = $tipo->id;
        }

        unset($data['tipo_nombre']);

        $gasto->update($data);
        $gasto->load(['tipo', 'presupuesto']);

        return response()->json($gasto);
    }

    // DELETE /api/gastos/{id} - Eliminar gasto
    public function destroyGasto(Request $request, $id)
    {
        $gasto = Gasto::where('usuario_id', $request->user()->id)
            ->findOrFail($id);

        $gasto->delete();

        return response()->json(['message' => 'Gasto eliminado'], 200);
    }

    // ============ ESTADÍSTICAS ============

    // GET /api/presupuestos/{id}/estadisticas - Estadísticas detalladas de un presupuesto
    public function estadisticasPresupuesto(Request $request, $id)
    {
        $presupuesto = Presupuesto::where('usuario_id', $request->user()->id)
            ->with(['gastos.tipo'])
            ->findOrFail($id);

        $totalGastado = $presupuesto->gastos->sum('monto');
        $saldoRestante = $presupuesto->monto_total - $totalGastado;
        $porcentajeUtilizado = $presupuesto->monto_total > 0 
            ? round(($totalGastado / $presupuesto->monto_total) * 100, 2) 
            : 0;

        // Gastos por tipo
        $gastosPorTipo = $presupuesto->gastos->groupBy('tipo.nombre')->map(function ($gastos, $tipo) {
            return [
                'tipo' => $tipo,
                'cantidad' => $gastos->count(),
                'total' => round($gastos->sum('monto'), 2),
            ];
        })->values();

        // Gastos por día
        $gastosPorDia = $presupuesto->gastos->groupBy(function ($gasto) {
            return $gasto->fecha->format('Y-m-d');
        })->map(function ($gastos, $fecha) {
            return [
                'fecha' => $fecha,
                'cantidad' => $gastos->count(),
                'total' => round($gastos->sum('monto'), 2),
            ];
        })->values();

        // Promedio diario
        $diasConGastos = $gastosPorDia->count();
        $promedioDiario = $diasConGastos > 0 ? round($totalGastado / $diasConGastos, 2) : 0;

        return response()->json([
            'presupuesto' => [
                'id' => $presupuesto->id,
                'nombre' => $presupuesto->nombre,
                'monto_total' => $presupuesto->monto_total,
                'moneda' => $presupuesto->moneda,
            ],
            'resumen' => [
                'total_gastado' => round($totalGastado, 2),
                'saldo_restante' => round($saldoRestante, 2),
                'porcentaje_utilizado' => $porcentajeUtilizado,
                'cantidad_gastos' => $presupuesto->gastos->count(),
                'promedio_por_gasto' => $presupuesto->gastos->count() > 0 
                    ? round($totalGastado / $presupuesto->gastos->count(), 2) 
                    : 0,
                'promedio_diario' => $promedioDiario,
            ],
            'gastos_por_tipo' => $gastosPorTipo,
            'gastos_por_dia' => $gastosPorDia,
        ]);
    }
}