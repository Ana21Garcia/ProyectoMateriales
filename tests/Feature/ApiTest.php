<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * API local /api/v1: cada módulo responde en JSON con las mismas reglas que las vistas.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Carga los datos de ejemplo (InventarioEjemploSeeder) antes de cada prueba.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_sin_sesion_responde_401_en_json(): void
    {
        $this->getJson(route('api.v1.movimientos.index'))
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_inicia_y_cierra_sesion(): void
    {
        $this->postJson(route('api.v1.sesion.store'), ['correo' => 'maria.lopez@itssmt.edu.mx', 'contrasena' => 'incorrecta'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo' => 'El correo o la contraseña no son correctos.']);

        $usuario = Usuario::factory()->create();

        $this->postJson(route('api.v1.sesion.store'), ['correo' => $usuario->Correo_Usuario, 'contrasena' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $usuario->Id_Usuario)
            ->assertJsonStructure(['csrf_token']);

        $this->assertAuthenticatedAs($usuario);

        $this->deleteJson(route('api.v1.sesion.destroy'))->assertOk();
        $this->assertGuest();
    }

    public function test_lista_filtra_y_muestra_movimientos(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->getJson(route('api.v1.movimientos.index'))
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'fecha', 'tipo' => ['valor', 'etiqueta'], 'estado' => ['valor', 'etiqueta'], 'mueble' => ['id', 'codigo', 'nombre'], 'area_destino']],
                'links', 'meta' => ['current_page', 'total'],
            ]);

        $this->getJson(route('api.v1.movimientos.index', ['estado' => 'rechazada']))
            ->assertOk()
            ->assertJsonFragment(['nombre' => 'Campana de extracción'])
            ->assertJsonMissing(['nombre' => 'Proyector']);

        $this->getJson(route('api.v1.movimientos.show', 2))
            ->assertOk()
            ->assertJsonPath('data.estado.valor', 'en_curso');

        $this->getJson(route('api.v1.movimientos.show', 999))->assertNotFound();
    }

    public function test_registra_valida_y_cierra_un_movimiento(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->postJson(route('api.v1.movimientos.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['id_mueble', 'tipo_mov', 'fech_mov']);

        // El mueble 4 ya tiene el movimiento 2 en curso.
        $this->postJson(route('api.v1.movimientos.store'), [
            'id_mueble' => 4, 'id_area_destino' => 1, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-26',
        ])->assertJsonValidationErrors(['id_mueble' => 'Este mueble ya tiene un movimiento en curso.']);

        $this->postJson(route('api.v1.movimientos.store'), [
            'id_mueble' => 1, 'id_area_destino' => 6, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-26', 'observaciones_mov' => 'Prueba',
        ])->assertCreated()
            ->assertJsonPath('data.id', 6)
            ->assertJsonPath('data.estado.valor', 'en_curso')
            ->assertJsonPath('data.area_destino.id', 6);

        $this->patchJson(route('api.v1.movimientos.estado', 6), ['estado_mov' => 'completada'])
            ->assertOk()
            ->assertJsonPath('data.estado.valor', 'completada');

        // Un movimiento cerrado es historial.
        $this->putJson(route('api.v1.movimientos.update', 6), [
            'id_mueble' => 1, 'id_area_destino' => 2, 'tipo_mov' => 'traslado', 'fech_mov' => '2026-11-26',
        ])->assertConflict()->assertJson(['message' => 'Solo se pueden editar movimientos en curso.']);

        $this->deleteJson(route('api.v1.movimientos.destroy', 6))->assertConflict();
        $this->deleteJson(route('api.v1.movimientos.destroy', 3))->assertOk();
        $this->getJson(route('api.v1.movimientos.show', 3))->assertNotFound();
    }

    public function test_resguardos_con_foto_y_solo_los_propios(): void
    {
        Storage::fake('local');
        $this->actingAs(Usuario::query()->findOrFail(1));

        $this->getJson(route('api.v1.resguardos.index'))
            ->assertOk()
            ->assertJsonFragment(['folio' => 'RES-2026-0001']);

        $this->post(route('api.v1.resguardos.store'), [
            'id_mueble' => 4, 'id_usuario' => 3, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-30', 'estado_resguardo' => 'activo',
            'foto_resguardo' => UploadedFile::fake()->image('proyector.jpg'),
        ], ['Content-Type' => 'multipart/form-data'])
            ->assertCreated()
            ->assertJsonPath('data.folio', 'RES-2026-0006')
            ->assertJsonPath('data.responsable.id', 3);

        $this->assertNotNull($this->getJson(route('api.v1.resguardos.show', 6))->json('data.foto_url'));

        $this->putJson(route('api.v1.resguardos.update', 6), [
            'id_mueble' => 4, 'id_usuario' => 2, 'id_ubi' => 5, 'fech_resguardo' => '2026-11-30', 'estado_resguardo' => 'liberado',
        ])->assertOk()->assertJsonPath('data.estado.valor', 'liberado');

        // Otra persona no ve los resguardos que registró María.
        $this->actingAs(Usuario::factory()->create());
        $this->getJson(route('api.v1.resguardos.show', 6))->assertNotFound();
        $this->deleteJson(route('api.v1.resguardos.destroy', 6))->assertNotFound();
    }

    public function test_crud_de_areas(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->postJson(route('api.v1.areas.store'), ['nombre_area' => 'Aula B-12', 'id_edificio' => 2, 'estatus' => 'Activo'])
            ->assertJsonValidationErrors(['nombre_area' => 'Ya existe un área con ese nombre en el edificio seleccionado.']);

        $id = $this->postJson(route('api.v1.areas.store'), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Activo'])
            ->assertCreated()
            ->assertJsonPath('data.edificio.nombre', 'Edificio B')
            ->json('data.id');

        $this->putJson(route('api.v1.areas.update', $id), ['nombre_area' => 'Salón B9', 'id_edificio' => 2, 'estatus' => 'Inactivo'])
            ->assertOk()
            ->assertJsonPath('data.estatus.valor', 'Inactivo');

        $this->getJson(route('api.v1.areas.index', ['buscar' => 'B9']))->assertJsonCount(1, 'data');

        // El área 1 tiene muebles y resguardos.
        $this->deleteJson(route('api.v1.areas.destroy', 1))->assertConflict();
        $this->deleteJson(route('api.v1.areas.destroy', $id))->assertOk();
    }

    public function test_muebles_sin_exponer_rutas_de_archivos(): void
    {
        Storage::fake('local');
        $this->actingAs(Usuario::factory()->create());

        $respuesta = $this->post(route('api.v1.muebles.store'), [
            'codigo_mueble' => 'its-mob-0300', 'nombre_mueble' => 'Archivero', 'categoria' => 'Mobiliario',
            'id_area' => 5, 'estado_mueble' => 'Bueno', 'piezas' => 2,
            'facturas' => [UploadedFile::fake()->create('factura.pdf', 100, 'application/pdf')],
        ], ['Content-Type' => 'multipart/form-data'])
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'ITS-MOB-0300')
            ->assertJsonPath('data.piezas', 2)
            ->assertJsonPath('data.facturas.0.nombre', 'factura.pdf');

        $this->assertStringNotContainsString('facturas-muebles/', $respuesta->getContent());

        $id = $respuesta->json('data.id');

        $this->getJson(route('api.v1.muebles.show', $id))->assertOk()->assertJsonPath('puede_eliminarse', true);
        $this->getJson(route('api.v1.muebles.index', ['buscar' => 'ITS-MOB-0300']))->assertJsonCount(1, 'data');

        $this->deleteJson(route('api.v1.muebles.facturas.eliminar', [$id, $respuesta->json('data.facturas.0.id')]))->assertOk();

        // El mueble 1 tiene historial.
        $this->deleteJson(route('api.v1.muebles.destroy', 1))->assertConflict();
        $this->deleteJson(route('api.v1.muebles.destroy', $id))->assertOk();
    }

    public function test_registra_y_aprueba_un_ingreso(): void
    {
        $this->actingAs(Usuario::factory()->administrador()->create());

        $this->postJson(route('api.v1.ingresos.store'), [
            'nombre_mueble' => 'Pizarrón blanco', 'codigo_mueble' => 'ITS-MOB-0200', 'categoria' => 'Mobiliario',
            'id_area' => 5, 'id_usuario' => 3, 'fecha_ingreso' => '2026-12-01', 'precio' => '1850.50',
        ])->assertCreated()
            ->assertJsonPath('data.estado.valor', 'Pendiente')
            ->assertJsonPath('data.mueble.nombre', 'Pizarrón blanco');

        $this->patchJson(route('api.v1.ingresos.estado', 1), ['estado' => 'Pendiente'])->assertJsonValidationErrors('estado');

        $this->patchJson(route('api.v1.ingresos.estado', 1), ['estado' => 'Aprobado'])
            ->assertOk()
            ->assertJsonPath('data.estado.valor', 'Aprobado')
            ->assertJsonPath('data.mueble.estado.valor', 'Bueno');

        $this->patchJson(route('api.v1.ingresos.estado', 1), ['estado' => 'Rechazado'])->assertConflict();

        $this->getJson(route('api.v1.ingresos.index', ['estado' => 'Aprobado']))->assertJsonCount(1, 'data');
        $this->getJson(route('api.v1.inventario.index', ['buscar' => 'ITS-MOB-0200']))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_personas_sin_contrasenas(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $respuesta = $this->getJson(route('api.v1.personas.index'))->assertOk();
        $this->assertStringNotContainsStringIgnoringCase('contra', $respuesta->getContent());

        $this->postJson(route('api.v1.personas.store'), [
            'nombre_usuario' => 'Ana', 'apaterno_usuario' => 'García', 'correo_usuario' => 'ANA.GARCIA@itssmt.edu.mx',
        ])->assertCreated()
            ->assertJsonPath('data.correo', 'ana.garcia@itssmt.edu.mx')
            ->assertJsonPath('data.roles', ['Resguardante'])
            ->assertJsonPath('data.rol', 'Resguardante');
    }

    public function test_catalogos_para_los_formularios(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->getJson(route('api.v1.catalogos.opciones'))
            ->assertOk()
            ->assertJsonFragment(['valor' => 'traslado', 'etiqueta' => 'Traslado'])
            ->assertJsonStructure(['data' => ['modulos_reporte' => [['valor', 'columnas']]]]);

        $this->getJson(route('api.v1.catalogos.areas'))->assertOk()->assertJsonFragment(['nombre' => 'Aula B-12']);
        $this->getJson(route('api.v1.catalogos.personas'))->assertOk()->assertJsonFragment(['nombre_completo' => 'Laura Sánchez Ortiz']);
        $this->getJson(route('api.v1.catalogos.muebles'))->assertOk()->assertJsonFragment(['nombre' => 'Proyector']);
        $this->getJson(route('api.v1.catalogos.edificios'))->assertOk()->assertJsonFragment(['nombre' => 'Edificio C']);
    }

    public function test_vista_previa_y_reportes_guardados(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $parametros = ['modulo' => 'movimientos', 'columnas' => ['id', 'mueble'], 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-12-31'];

        $this->postJson(route('api.v1.reportes.vista-previa'), [...$parametros, 'columnas' => ['inexistente']])
            ->assertJsonValidationErrors('columnas.0');

        $this->postJson(route('api.v1.reportes.vista-previa'), $parametros)
            ->assertOk()
            ->assertJsonPath('data.modulo', 'movimientos')
            ->assertJsonStructure(['data' => ['titulo', 'encabezados', 'filas', 'total']]);

        $this->postJson(route('api.v1.reportes.guardar'), $parametros)->assertJsonValidationErrors('nombre');

        $id = $this->postJson(route('api.v1.reportes.guardar'), [...$parametros, 'nombre' => 'Movimientos del año'])
            ->assertCreated()
            ->json('data.id');

        $this->getJson(route('api.v1.reportes.guardados'))->assertJsonFragment(['nombre' => 'Movimientos del año']);

        // Los reportes guardados son de quien los creó.
        $this->actingAs(Usuario::factory()->create());
        $this->deleteJson(route('api.v1.reportes.eliminar', $id))->assertNotFound();
    }

    public function test_perfil_y_contrasena(): void
    {
        $usuario = Usuario::factory()->create(['Nombre_Usuario' => 'Ana']);
        $this->actingAs($usuario);

        $this->getJson(route('api.v1.perfil.show'))
            ->assertOk()
            ->assertJsonPath('data.nombre', 'Ana')
            ->assertJsonStructure(['data' => ['totales', 'pendientes', 'roles']]);

        $this->putJson(route('api.v1.perfil.update'), [
            'nombre_usuario' => 'Ana Karen', 'apaterno_usuario' => 'García', 'correo_usuario' => $usuario->Correo_Usuario,
        ])->assertOk()->assertJsonPath('data.nombre', 'Ana Karen');

        $this->putJson(route('api.v1.perfil.contrasena'), [
            'contrasena_actual' => 'incorrecta', 'contrasena' => 'Nueva#Clave2026', 'contrasena_confirmation' => 'Nueva#Clave2026',
        ])->assertJsonValidationErrors(['contrasena_actual' => 'La contraseña actual no es correcta.']);
    }

    public function test_el_asistente_responde_por_la_api(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->postJson(route('api.v1.ayuda.preguntar'), ['pregunta' => '¿Cómo registro un resguardo?'])
            ->assertOk()
            ->assertJsonStructure(['mensaje', 'enlaces', 'sugerencias']);
    }
}
