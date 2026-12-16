<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use App\Models\CronogramaEtapa;
use App\Models\CronogramaSistema;
use App\Models\Unidad;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Cronograma de desarrollo de sistemas (formato TECN-001-CRON).
 */
class CronogramaController extends Controller
{
    private const CODIGO = 'TECN-001-CRON';
    private const VERSION = '000';
    private const VIGENCIA = '22/10/2025';
    private const AZUL = '13294B';

    public function __construct()
    {
        $this->middleware('auth');
    }

    // ===================== LISTADO =====================

    public function index()
    {
        $arrayUnidades = Unidad::orderBy('nombre')->get(['id', 'nombre']);

        return view('backend.admin.cronogramas.vistacronogramas', compact('arrayUnidades'));
    }

    public function tabla()
    {
        $unidades = Unidad::pluck('nombre', 'id');

        $arrayCronogramas = CronogramaSistema::withCount('etapas')
            ->withAvg('etapas', 'avance')
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) use ($unidades) {
                $item->nombreUnidad = $unidades[$item->id_unidad] ?? '';
                $item->avanceGeneral = (int) round($item->etapas_avg_avance ?? 0);

                return $item;
            });

        return view('backend.admin.cronogramas.tablacronogramas', compact('arrayCronogramas'));
    }

    public function nuevo(Request $request)
    {
        $validar = Validator::make($request->all(), $this->reglasDatos(), $this->mensajes());
        if ($validar->fails()) {
            return ['success' => 0, 'mensaje' => $validar->errors()->first()];
        }

        DB::beginTransaction();
        try {
            $sistema = CronogramaSistema::create($this->datosSistema($request) + ['id_usuario' => Auth::id()]);

            foreach (CronogramaSistema::ETAPAS_BASE as $orden => [$etapa, $actividades]) {
                $sistema->etapas()->create(['orden' => $orden + 1, 'etapa' => $etapa, 'actividades' => $actividades]);
            }

            DB::commit();
            return ['success' => 1, 'id' => $sistema->id];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    public function borrar(Request $request)
    {
        $sistema = CronogramaSistema::find($request->id);
        if (!$sistema) {
            return ['success' => 0];
        }

        $sistema->delete(); // las etapas se borran en cascada

        return ['success' => 1];
    }

    // ===================== DETALLE =====================

    public function ver($id)
    {
        $sistema = CronogramaSistema::with('etapas')->findOrFail($id);
        $arrayUnidades = Unidad::orderBy('nombre')->get(['id', 'nombre']);
        $arrayPersonal = Administrador::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))
            ->orderBy('nombre')->pluck('nombre');

        $etapas = $this->etapasParaPantalla($sistema->etapas);

        return view('backend.admin.cronogramas.vistacronograma', compact('sistema', 'arrayUnidades', 'arrayPersonal', 'etapas'));
    }

    /** Guarda los datos del sistema y todas sus etapas en una sola vez. */
    public function guardar(Request $request, $id)
    {
        $sistema = CronogramaSistema::find($id);
        if (!$sistema) {
            return ['success' => 0, 'mensaje' => 'El sistema ya no existe'];
        }

        $reglas = $this->reglasDatos() + [
            'etapas' => 'required|array|min:1',
            'etapas.*.id' => 'nullable|integer',
            'etapas.*.etapa' => 'required|string|max:100',
            'etapas.*.actividades' => 'nullable|string|max:3000',
            'etapas.*.responsable' => 'nullable|string|max:150',
            'etapas.*.fecha_inicio' => 'nullable|date',
            'etapas.*.fecha_fin' => 'nullable|date',
            'etapas.*.avance' => 'nullable|integer|min:0|max:100',
            'etapas.*.observaciones' => 'nullable|string|max:3000',
        ];
        $mensajes = $this->mensajes() + [
            'etapas.required' => 'Agregue al menos una etapa',
            'etapas.*.etapa.required' => 'Cada etapa necesita un nombre',
            'etapas.*.avance.max' => 'El avance no puede ser mayor que 100',
            'etapas.*.avance.min' => 'El avance no puede ser negativo',
        ];

        $validar = Validator::make($request->all(), $reglas, $mensajes);
        $validar->after(function ($v) use ($request) {
            foreach ((array) $request->etapas as $i => $etapa) {
                $ini = $etapa['fecha_inicio'] ?? null;
                $fin = $etapa['fecha_fin'] ?? null;
                if ($ini && $fin && $fin < $ini) {
                    $v->errors()->add("etapas.$i.fecha_fin", 'En la etapa "' . ($etapa['etapa'] ?? ($i + 1)) . '" la fecha fin es anterior a la de inicio');
                }
            }
        });

        if ($validar->fails()) {
            return ['success' => 0, 'mensaje' => $validar->errors()->first()];
        }

        DB::beginTransaction();
        try {
            $sistema->update($this->datosSistema($request));

            $conservar = [];
            foreach (array_values($request->etapas) as $orden => $dato) {
                $valores = [
                    'orden' => $orden + 1,
                    'etapa' => mb_strtoupper($this->texto($dato['etapa']), 'UTF-8'),
                    'actividades' => $this->texto($dato['actividades'] ?? null),
                    'responsable' => $this->texto($dato['responsable'] ?? null),
                    'fecha_inicio' => ($dato['fecha_inicio'] ?? null) ?: null,
                    'fecha_fin' => ($dato['fecha_fin'] ?? null) ?: null,
                    'avance' => (int) ($dato['avance'] ?? 0),
                    'observaciones' => $this->texto($dato['observaciones'] ?? null),
                ];

                // solo se actualizan etapas de este mismo sistema
                $etapa = !empty($dato['id']) ? $sistema->etapas()->whereKey($dato['id'])->first() : null;
                if ($etapa) {
                    $etapa->update($valores);
                } else {
                    $etapa = $sistema->etapas()->create($valores);
                }
                $conservar[] = $etapa->id;
            }

            // las que se quitaron en pantalla
            $sistema->etapas()->whereNotIn('id', $conservar)->delete();

            DB::commit();
            return ['success' => 1, 'etapas' => $this->etapasParaPantalla($sistema->etapas()->get())];
        } catch (\Throwable $e) {
            Log::info('error ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // ===================== REPORTES =====================

    public function pdf($id)
    {
        [$sistema, $etapas, $nombreUnidad] = $this->datosReporte($id);

        $mpdf = new \Mpdf\Mpdf([
            'tempDir' => sys_get_temp_dir(),
            'format' => 'LETTER',
            'orientation' => 'L',
        ]);
        $mpdf->SetTitle('Cronograma - ' . $sistema->nombre);
        $mpdf->showImageErrors = false;

        $logo = public_path('images/gobiernologo.jpg');
        $azul = '#' . self::AZUL;
        $celda = "border:0.8px solid #000; padding:4px 6px;";

        $html = "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
            <tr>
                <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                    <table width='100%'>
                        <tr>
                            <td style='width:30%; text-align:left;'><img src='{$logo}' style='height:38px'></td>
                            <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>SANTA ANA NORTE<br>EL SALVADOR</td>
                        </tr>
                    </table>
                </td>
                <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                    CRONOGRAMA DE DESARROLLO DE SISTEMAS
                </td>
                <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                    <table width='100%' style='font-size:10px;'>
                        <tr>
                            <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                            <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>" . self::CODIGO . "</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                            <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>" . self::VERSION . "</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                            <td style='padding:4px 6px; text-align:center;'>" . self::VIGENCIA . "</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <p style='text-align:center; font-weight:bold; font-size:13px; margin:14px 0;'>UNIDAD DE TECNOLOGÍAS DE LA INFORMACIÓN</p>";

        $datos = [
            'NOMBRE DEL SISTEMA:' => $sistema->nombre,
            'UNIDAD SOLICITANTE:' => $nombreUnidad,
            'FECHA DE INICIO:' => $this->fechaDMY($sistema->fecha_inicio),
            'DESCRIPCIÓN DEL SISTEMA:' => $sistema->descripcion,
        ];

        $html .= "<table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:10px;'>";
        foreach ($datos as $etiqueta => $valor) {
            $html .= "<tr>
                <td style='{$celda} width:22%; background:{$azul}; color:#fff; font-weight:bold;'>{$etiqueta}</td>
                <td style='{$celda}'>" . nl2br(e((string) $valor)) . "</td>
            </tr>";
        }
        $html .= '</table>';

        $columnas = ['ETAPA' => '13%', 'ACTIVIDADES PRINCIPALES' => '22%', 'RESPONSABLE' => '14%', 'FECHA INI.' => '8%',
            'FECHA FIN' => '8%', 'AVANCE (%)' => '7%', 'OBSERVACIONES' => '28%'];

        $html .= "<table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:10px; margin-top:-1px;'><tr>";
        foreach ($columnas as $titulo => $ancho) {
            $html .= "<td style='{$celda} width:{$ancho}; background:{$azul}; color:#fff; font-weight:bold; text-align:center;'>{$titulo}</td>";
        }
        $html .= '</tr>';

        foreach ($etapas as $etapa) {
            $html .= "<tr>
                <td style='{$celda}'>" . e($etapa->etapa) . "</td>
                <td style='{$celda}'>" . nl2br(e((string) $etapa->actividades)) . "</td>
                <td style='{$celda}'>" . e((string) $etapa->responsable) . "</td>
                <td style='{$celda} text-align:center;'>" . $this->fechaDMY($etapa->fecha_inicio) . "</td>
                <td style='{$celda} text-align:center;'>" . $this->fechaDMY($etapa->fecha_fin) . "</td>
                <td style='{$celda} text-align:center;'>" . (int) $etapa->avance . "%</td>
                <td style='{$celda}'>" . nl2br(e((string) $etapa->observaciones)) . "</td>
            </tr>";
        }

        $html .= "<tr>
            <td colspan='5' style='{$celda} text-align:right; font-weight:bold;'>AVANCE GENERAL</td>
            <td style='{$celda} text-align:center; font-weight:bold;'>" . $this->avanceGeneral($etapas) . "%</td>
            <td style='{$celda}'></td>
        </tr></table>";

        $mpdf->SetFooter('Generado el ' . date('d/m/Y') . '||Página {PAGENO} de {nbpg}');
        $mpdf->WriteHTML($html);

        $archivo = 'cronograma_' . $this->nombreArchivo($sistema->nombre) . '.pdf';

        return response($mpdf->Output($archivo, \Mpdf\Output\Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $archivo . '"',
        ]);
    }

    public function excel($id)
    {
        [$sistema, $etapas, $nombreUnidad] = $this->datosReporte($id);

        $libro = new Spreadsheet();
        $libro->getProperties()->setTitle('Cronograma - ' . $sistema->nombre)->setCreator('Unidad de Tecnologías de la Información');
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Cronograma');
        $hoja->getDefaultRowDimension()->setRowHeight(18);
        $hoja->getParent()->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);

        foreach (['A' => 18, 'B' => 30, 'C' => 20, 'D' => 12, 'E' => 12, 'F' => 11, 'G' => 40] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }

        $borde = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]];
        $centro = ['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]];
        $azul = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::AZUL]],
        ];

        // ---- Encabezado (filas 1 a 3) ----
        $hoja->mergeCells('A1:B3');
        $hoja->mergeCells('C1:E3');
        $hoja->setCellValue('C1', 'CRONOGRAMA DE DESARROLLO DE SISTEMAS');
        $hoja->getStyle('C1:E3')->applyFromArray($centro)->getFont()->setBold(true)->setSize(12);
        $hoja->fromArray([['Código:', self::CODIGO], ['Versión:', self::VERSION], ['Fecha de vigencia:', self::VIGENCIA]], null, 'F1');
        $hoja->getStyle('F1:F3')->getFont()->setBold(true);
        $hoja->getStyle('F1:G3')->applyFromArray($centro);
        $hoja->getStyle('A1:G3')->applyFromArray($borde);
        foreach ([1, 2, 3] as $fila) {
            $hoja->getRowDimension($fila)->setRowHeight(22);
        }

        $logo = public_path('images/gobiernologo.jpg');
        if (is_file($logo)) {
            $dibujo = new Drawing();
            $dibujo->setPath($logo);
            $dibujo->setHeight(54);
            $dibujo->setCoordinates('A1');
            $dibujo->setOffsetX(8);
            $dibujo->setOffsetY(6);
            $dibujo->setWorksheet($hoja);
        }
        // el logo queda a la izquierda y el nombre a la derecha de la celda combinada A1:B3
        $hoja->setCellValue('A1', "SANTA ANA NORTE\nEL SALVADOR");
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('104E8C');
        $hoja->getStyle('A1')->getAlignment()->setWrapText(true)
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);

        // ---- Título ----
        $hoja->mergeCells('A5:G5');
        $hoja->setCellValue('A5', 'UNIDAD DE TECNOLOGÍAS DE LA INFORMACIÓN');
        $hoja->getStyle('A5')->applyFromArray($centro)->getFont()->setBold(true)->setSize(12);
        $hoja->getRowDimension(5)->setRowHeight(24);

        // ---- Datos del sistema ----
        $fila = 7;
        $datos = [
            'NOMBRE DEL SISTEMA:' => $sistema->nombre,
            'UNIDAD SOLICITANTE:' => $nombreUnidad,
            'FECHA DE INICIO:' => $this->fechaDMY($sistema->fecha_inicio),
            'DESCRIPCIÓN DEL SISTEMA:' => (string) $sistema->descripcion,
        ];
        foreach ($datos as $etiqueta => $valor) {
            $hoja->mergeCells("A{$fila}:B{$fila}");
            $hoja->mergeCells("C{$fila}:G{$fila}");
            $hoja->setCellValue("A{$fila}", $etiqueta);
            $hoja->setCellValueExplicit("C{$fila}", $valor, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->getStyle("A{$fila}:B{$fila}")->applyFromArray($azul);
            $hoja->getStyle("C{$fila}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $lineas = max(1, (int) ceil(mb_strlen($valor) / 120) + substr_count($valor, "\n"));
            $hoja->getRowDimension($fila)->setRowHeight(max(18, 15 * $lineas));
            $fila++;
        }
        $hoja->getStyle('A7:G' . ($fila - 1))->applyFromArray($borde);

        // ---- Etapas ----
        $inicioTabla = $fila;
        $hoja->fromArray([['ETAPA', 'ACTIVIDADES PRINCIPALES', 'RESPONSABLE', 'FECHA INI.', 'FECHA FIN', 'AVANCE (%)', 'OBSERVACIONES']], null, "A{$fila}");
        $hoja->getStyle("A{$fila}:G{$fila}")->applyFromArray($azul)->applyFromArray($centro);
        $fila++;

        foreach ($etapas as $etapa) {
            $hoja->setCellValue("A{$fila}", $etapa->etapa);
            $hoja->setCellValueExplicit("B{$fila}", (string) $etapa->actividades, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->setCellValueExplicit("C{$fila}", (string) $etapa->responsable, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $this->celdaFecha($hoja, "D{$fila}", $etapa->fecha_inicio);
            $this->celdaFecha($hoja, "E{$fila}", $etapa->fecha_fin);
            $hoja->setCellValue("F{$fila}", ((int) $etapa->avance) / 100);
            $hoja->setCellValueExplicit("G{$fila}", (string) $etapa->observaciones, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $hoja->getStyle("A{$fila}:G{$fila}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $hoja->getStyle("D{$fila}:F{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $fila++;
        }

        // avance general = promedio de las etapas (fórmula, se actualiza si editan el Excel)
        $hoja->mergeCells("A{$fila}:E{$fila}");
        $hoja->setCellValue("A{$fila}", 'AVANCE GENERAL');
        $hoja->setCellValue("F{$fila}", $etapas->isEmpty() ? 0 : '=AVERAGE(F' . ($inicioTabla + 1) . ':F' . ($fila - 1) . ')');
        $hoja->getStyle("A{$fila}:F{$fila}")->getFont()->setBold(true);
        $hoja->getStyle("A{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $hoja->getStyle("F{$fila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $hoja->getStyle('F' . ($inicioTabla + 1) . ":F{$fila}")->getNumberFormat()->setFormatCode('0%');
        $hoja->getStyle("A{$inicioTabla}:G{$fila}")->applyFromArray($borde);

        // impresión: carta horizontal, ajustado al ancho
        $hoja->getPageSetup()
            ->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_LETTER)
            ->setFitToWidth(1)->setFitToHeight(0);
        $hoja->setSelectedCell('A1');

        $archivo = 'cronograma_' . $this->nombreArchivo($sistema->nombre) . '.xlsx';

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, $archivo, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // ===================== AUXILIARES =====================

    /** Etapas con fechas en formato de input date, para la pantalla. */
    public function etapasParaPantalla($etapas): array
    {
        return $etapas->map(fn ($e) => [
            'id' => $e->id,
            'etapa' => $e->etapa,
            'actividades' => $e->actividades,
            'responsable' => $e->responsable,
            'fecha_inicio' => $e->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $e->fecha_fin?->format('Y-m-d'),
            'avance' => $e->avance,
            'observaciones' => $e->observaciones,
        ])->values()->all();
    }

    private function reglasDatos(): array
    {
        return [
            'nombre' => 'required|string|max:200',
            'unidad' => 'nullable|exists:unidad,id',
            'fecha_inicio' => 'nullable|date',
            'descripcion' => 'nullable|string|max:3000',
        ];
    }

    private function mensajes(): array
    {
        return [
            'nombre.required' => 'Escriba el nombre del sistema',
            'nombre.max' => 'El nombre es muy largo (máximo 200 caracteres)',
            'unidad.exists' => 'La unidad seleccionada no existe',
            'fecha_inicio.date' => 'La fecha de inicio no es válida',
            'etapas.*.fecha_inicio.date' => 'Una fecha de inicio no es válida',
            'etapas.*.fecha_fin.date' => 'Una fecha fin no es válida',
            'etapas.*.avance.integer' => 'El avance debe ser un número entero',
            'etapas.*.etapa.max' => 'El nombre de una etapa es muy largo (máximo 100 caracteres)',
        ];
    }

    private function datosSistema(Request $request): array
    {
        return [
            'nombre' => mb_strtoupper($this->texto($request->nombre), 'UTF-8'),
            'id_unidad' => $request->unidad ?: null,
            'fecha_inicio' => $request->fecha_inicio ?: null,
            'descripcion' => $this->texto($request->descripcion),
        ];
    }

    private function datosReporte($id): array
    {
        $sistema = CronogramaSistema::with('etapas')->findOrFail($id);
        $nombreUnidad = Unidad::where('id', $sistema->id_unidad)->value('nombre') ?? '';

        return [$sistema, $sistema->etapas, $nombreUnidad];
    }

    private function avanceGeneral($etapas): int
    {
        return $etapas->isEmpty() ? 0 : (int) round($etapas->avg('avance'));
    }

    private function celdaFecha($hoja, string $celda, $fecha): void
    {
        if (!$fecha) {
            return;
        }
        $hoja->setCellValue($celda, \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(Carbon::parse($fecha)));
        $hoja->getStyle($celda)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    }

    private function texto($valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    private function fechaDMY($fecha): string
    {
        return $fecha ? Carbon::parse($fecha)->format('d/m/Y') : '';
    }

    private function nombreArchivo(string $nombre): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(\Illuminate\Support\Str::ascii($nombre))), '_') ?: 'sistema';
    }
}
