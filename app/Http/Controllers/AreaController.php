<?php

namespace App\Http\Controllers;

use App\Enums\Estatus;
use App\Http\Requests\AreaRequest;
use App\Repositories\AreaRepository;
use App\Repositories\CatalogoRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function __construct(
        private AreaRepository $areas,
        private CatalogoRepository $catalogo,
    ) {}

    public function index(Request $request): View
    {
        $estatus = Estatus::tryFrom((string) $request->query('estado'));

        return view('areas.index', [
            'areas' => $this->areas->all($estatus, $request->query('buscar')),
            'estadoActual' => $estatus,
        ]);
    }

    public function create(): View
    {
        return view('areas.create', $this->datosFormulario());
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        $area = $this->areas->create($request->validated());

        return redirect()
            ->route('areas.index')
            ->with('status', "Área «{$area->nombre_area}» agregada. Ya puedes usarla en los movimientos.");
    }

    public function edit(int $area): View
    {
        return view('areas.edit', [
            ...$this->datosFormulario(),
            'area' => $this->areas->findOrFail($area),
        ]);
    }

    public function update(AreaRequest $request, int $area): RedirectResponse
    {
        $this->areas->findOrFail($area);
        $actualizada = $this->areas->update($area, $request->validated());

        return redirect()
            ->route('areas.index')
            ->with('status', "Área «{$actualizada->nombre_area}» actualizada.");
    }

    public function destroy(int $area): RedirectResponse
    {
        $registro = $this->areas->findOrFail($area);

        if ($this->areas->estaEnUso($area)) {
            return back()->with('error', "El área «{$registro->nombre_area}» tiene muebles, resguardos o movimientos registrados. Márcala como Inactiva en lugar de eliminarla.");
        }

        $this->areas->delete($area);

        return redirect()
            ->route('areas.index')
            ->with('status', "Área «{$registro->nombre_area}» eliminada.");
    }

    /**
     * @return array<string, mixed>
     */
    private function datosFormulario(): array
    {
        return [
            'edificios' => $this->catalogo->edificios(),
            'estatus' => Estatus::cases(),
        ];
    }
}
