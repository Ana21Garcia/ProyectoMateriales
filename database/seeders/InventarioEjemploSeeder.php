<?php

namespace Database\Seeders;

use App\Models\Edificio;
use App\Repositories\InventarioRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de ejemplo para inventario_muebles. Solo llena las tablas que están
 * vacías, así que se puede correr varias veces sin duplicar ni borrar nada.
 */
class InventarioEjemploSeeder extends Seeder
{
    /**
     * Contraseña inicial de los usuarios de ejemplo. Cambiarla al entrar.
     */
    public const CONTRASENA_INICIAL = 'materiales2026';

    public function run(): void
    {
        $this->llenarSiEstaVacia('edificio', [
            ['Id_Edificio' => 1, 'Nombre_Edificio' => 'Edificio A', 'Descripcion_Edificio' => 'Dirección y administración', 'Planta' => 'Alta', 'Estatus' => 'Activo'],
            ['Id_Edificio' => 2, 'Nombre_Edificio' => 'Edificio B', 'Descripcion_Edificio' => 'Aulas y laboratorios', 'Planta' => 'Baja', 'Estatus' => 'Activo'],
            ['Id_Edificio' => 3, 'Nombre_Edificio' => 'Edificio C', 'Descripcion_Edificio' => 'Centro de cómputo', 'Planta' => 'Baja', 'Estatus' => 'Activo'],
        ]);

        // Cada planta es un registro de edificio; se agregan las que falten.
        foreach ([
            ['Nombre_Edificio' => 'Edificio A', 'Planta' => 'Baja', 'Descripcion_Edificio' => 'Dirección y administración'],
            ['Nombre_Edificio' => 'Edificio B', 'Planta' => 'Alta', 'Descripcion_Edificio' => 'Aulas y laboratorios'],
            ['Nombre_Edificio' => 'Edificio C', 'Planta' => 'Alta', 'Descripcion_Edificio' => 'Centro de cómputo'],
        ] as $planta) {
            Edificio::query()->firstOrCreate(
                ['Nombre_Edificio' => $planta['Nombre_Edificio'], 'Planta' => $planta['Planta']],
                ['Descripcion_Edificio' => $planta['Descripcion_Edificio'], 'Estatus' => 'Activo'],
            );
        }

        $this->llenarSiEstaVacia('area', [
            ['Id_Area' => 1, 'Nombre_Area' => 'Recursos Materiales', 'Descripcion_Area' => 'Control de bienes e inventario', 'Estatus' => 'Activo', 'Id_Edificio' => 1],
            ['Id_Area' => 2, 'Nombre_Area' => 'Dirección General', 'Descripcion_Area' => 'Oficinas de dirección', 'Estatus' => 'Activo', 'Id_Edificio' => 1],
            ['Id_Area' => 3, 'Nombre_Area' => 'Servicios Escolares', 'Descripcion_Area' => 'Atención a estudiantes', 'Estatus' => 'Activo', 'Id_Edificio' => 1],
            ['Id_Area' => 4, 'Nombre_Area' => 'Laboratorio de Química', 'Descripcion_Area' => 'Prácticas de laboratorio', 'Estatus' => 'Activo', 'Id_Edificio' => 2],
            ['Id_Area' => 5, 'Nombre_Area' => 'Aula B-12', 'Descripcion_Area' => 'Aula de clases', 'Estatus' => 'Activo', 'Id_Edificio' => 2],
            ['Id_Area' => 6, 'Nombre_Area' => 'Centro de Cómputo', 'Descripcion_Area' => 'Equipo de cómputo institucional', 'Estatus' => 'Activo', 'Id_Edificio' => 3],
            ['Id_Area' => 7, 'Nombre_Area' => 'Almacén General', 'Descripcion_Area' => 'Resguardo temporal de bienes', 'Estatus' => 'Activo', 'Id_Edificio' => 3],
        ]);

        $contrasena = Hash::make(self::CONTRASENA_INICIAL);

        $this->llenarSiEstaVacia('usuario', [
            ['Id_Usuario' => 1, 'Nombre_Usuario' => 'María', 'APaterno_Usuario' => 'López', 'AMaterno_Responsable' => 'Hernández', 'Correo_Usuario' => 'maria.lopez@itssmt.edu.mx', 'Contra_Usuario' => $contrasena, 'Area_adscripcion' => 'Recursos Materiales', 'Estatus' => 'Activo'],
            ['Id_Usuario' => 2, 'Nombre_Usuario' => 'Jorge', 'APaterno_Usuario' => 'Ramírez', 'AMaterno_Responsable' => 'Cruz', 'Correo_Usuario' => 'jorge.ramirez@itssmt.edu.mx', 'Contra_Usuario' => $contrasena, 'Area_adscripcion' => 'Centro de Cómputo', 'Estatus' => 'Activo'],
            ['Id_Usuario' => 3, 'Nombre_Usuario' => 'Laura', 'APaterno_Usuario' => 'Sánchez', 'AMaterno_Responsable' => 'Ortiz', 'Correo_Usuario' => 'laura.sanchez@itssmt.edu.mx', 'Contra_Usuario' => $contrasena, 'Area_adscripcion' => 'Laboratorio de Química', 'Estatus' => 'Activo'],
            ['Id_Usuario' => 4, 'Nombre_Usuario' => 'Ricardo', 'APaterno_Usuario' => 'Torres', 'AMaterno_Responsable' => 'Flores', 'Correo_Usuario' => 'ricardo.torres@itssmt.edu.mx', 'Contra_Usuario' => $contrasena, 'Area_adscripcion' => 'Dirección General', 'Estatus' => 'Activo'],
        ]);

        $this->llenarSiEstaVacia('mueble', [
            ['Id_Mueble' => 1, 'Nombre_Mueble' => 'Escritorio ejecutivo', 'Descripcion_Mueble' => 'Escritorio de madera con 3 cajones', 'Modelo_Mueble' => 'EJ-1200', 'Codigo_Mueble' => 'ITS-MOB-0001', 'Categoria' => 'Mobiliario', 'FechReg_Mueble' => '2024-02-15', 'Marca_Mueble' => 'Offiho', 'Estado_Mueble' => 'Bueno', 'Descri_ubicacion' => 'Oficina del jefe de departamento', 'Id_Area' => 1, 'Id_Usuario' => 1],
            ['Id_Mueble' => 2, 'Nombre_Mueble' => 'Silla ergonómica', 'Descripcion_Mueble' => 'Silla con respaldo de malla y ruedas', 'Modelo_Mueble' => 'ERGO-50', 'Codigo_Mueble' => 'ITS-MOB-0002', 'Categoria' => 'Mobiliario', 'FechReg_Mueble' => '2024-02-15', 'Marca_Mueble' => 'Steelcase', 'Estado_Mueble' => 'Bueno', 'Descri_ubicacion' => 'Junto a recepción', 'Id_Area' => 2, 'Id_Usuario' => 4],
            ['Id_Mueble' => 3, 'Nombre_Mueble' => 'Computadora de escritorio', 'Descripcion_Mueble' => 'Core i5, 16 GB RAM, monitor 24"', 'Modelo_Mueble' => 'OptiPlex 7010', 'Codigo_Mueble' => 'ITS-COM-0103', 'Categoria' => 'Equipo de cómputo', 'FechReg_Mueble' => '2024-08-01', 'Marca_Mueble' => 'Dell', 'Estado_Mueble' => 'Bueno', 'Descri_ubicacion' => 'Fila 2, lugar 5', 'Id_Area' => 6, 'Id_Usuario' => 2],
            ['Id_Mueble' => 4, 'Nombre_Mueble' => 'Proyector', 'Descripcion_Mueble' => 'Proyector 3LCD 3600 lúmenes', 'Modelo_Mueble' => 'PowerLite X49', 'Codigo_Mueble' => 'ITS-AV-0021', 'Categoria' => 'Audiovisual', 'FechReg_Mueble' => '2023-09-10', 'Marca_Mueble' => 'Epson', 'Estado_Mueble' => 'Regular', 'Descri_ubicacion' => 'Montado en techo', 'Id_Area' => 5, 'Id_Usuario' => 3],
            ['Id_Mueble' => 5, 'Nombre_Mueble' => 'Archivero metálico', 'Descripcion_Mueble' => 'Archivero de 4 gavetas tamaño oficio', 'Modelo_Mueble' => 'AR-4G', 'Codigo_Mueble' => 'ITS-MOB-0040', 'Categoria' => 'Mobiliario', 'FechReg_Mueble' => '2022-05-20', 'Marca_Mueble' => 'Lyon', 'Estado_Mueble' => 'Regular', 'Descri_ubicacion' => 'Pasillo de archivo', 'Id_Area' => 3, 'Id_Usuario' => 1],
            ['Id_Mueble' => 6, 'Nombre_Mueble' => 'Campana de extracción', 'Descripcion_Mueble' => 'Campana de extracción de gases 1.5 m', 'Modelo_Mueble' => 'CE-150', 'Codigo_Mueble' => 'ITS-LAB-0007', 'Categoria' => 'Equipo de laboratorio', 'FechReg_Mueble' => '2023-01-12', 'Marca_Mueble' => 'Labconco', 'Estado_Mueble' => 'Bueno', 'Descri_ubicacion' => 'Muro norte', 'Id_Area' => 4, 'Id_Usuario' => 3],
            ['Id_Mueble' => 7, 'Nombre_Mueble' => 'Impresora multifuncional', 'Descripcion_Mueble' => 'Impresora láser con escáner', 'Modelo_Mueble' => 'M428fdw', 'Codigo_Mueble' => 'ITS-COM-0150', 'Categoria' => 'Equipo de cómputo', 'FechReg_Mueble' => '2021-11-03', 'Marca_Mueble' => 'HP', 'Estado_Mueble' => 'Baja', 'Descri_ubicacion' => 'Estante de equipo en revisión', 'Id_Area' => 7, 'Id_Usuario' => 1],
        ]);

        $this->llenarSiEstaVacia('resguardo', [
            ['Folio_Resguardo' => 1, 'Fech_Resguardo' => '2026-01-12', 'Estado_Resguardo' => 'activo', 'Id_Mueble' => 1, 'Id_Usuario' => 1, 'Id_Ubi' => 1, 'Id_Usuario_Registro' => 1],
            ['Folio_Resguardo' => 2, 'Fech_Resguardo' => '2026-02-03', 'Estado_Resguardo' => 'activo', 'Id_Mueble' => 3, 'Id_Usuario' => 2, 'Id_Ubi' => 6, 'Id_Usuario_Registro' => 1],
            ['Folio_Resguardo' => 3, 'Fech_Resguardo' => '2026-03-21', 'Estado_Resguardo' => 'activo', 'Id_Mueble' => 6, 'Id_Usuario' => 3, 'Id_Ubi' => 4, 'Id_Usuario_Registro' => 1],
            ['Folio_Resguardo' => 4, 'Fech_Resguardo' => '2026-05-08', 'Estado_Resguardo' => 'liberado', 'Id_Mueble' => 2, 'Id_Usuario' => 1, 'Id_Ubi' => 1, 'Id_Usuario_Registro' => 1],
            ['Folio_Resguardo' => 5, 'Fech_Resguardo' => '2026-06-30', 'Estado_Resguardo' => 'cancelado', 'Id_Mueble' => 7, 'Id_Usuario' => 4, 'Id_Ubi' => 2, 'Id_Usuario_Registro' => 1],
        ]);

        $this->llenarSiEstaVacia('movimientos', [
            ['Id_mov' => 1, 'Fech_mov' => '2026-11-03 00:00:00', 'Tipo_mov' => 'traslado', 'FechVal_mov' => '2026-11-05', 'Estado_mov' => 'completada', 'Observaciones_mov' => 'Traslado por reorganización de oficinas.', 'Id_Mueble' => 2, 'Id_Area_Origen' => 1, 'Id_Area_Destino' => 2],
            ['Id_mov' => 2, 'Fech_mov' => '2026-11-18 00:00:00', 'Tipo_mov' => 'prestamo', 'FechVal_mov' => null, 'Estado_mov' => 'en_curso', 'Observaciones_mov' => 'Préstamo para evento de aniversario.', 'Id_Mueble' => 4, 'Id_Area_Origen' => 5, 'Id_Area_Destino' => 3],
            ['Id_mov' => 3, 'Fech_mov' => '2026-11-20 00:00:00', 'Tipo_mov' => 'mantenimiento', 'FechVal_mov' => null, 'Estado_mov' => 'en_curso', 'Observaciones_mov' => 'Revisión de fuente de poder.', 'Id_Mueble' => 3, 'Id_Area_Origen' => 6, 'Id_Area_Destino' => 7],
            ['Id_mov' => 4, 'Fech_mov' => '2026-10-28 00:00:00', 'Tipo_mov' => 'reasignacion', 'FechVal_mov' => '2026-10-30', 'Estado_mov' => 'rechazada', 'Observaciones_mov' => 'El área destino no cuenta con espacio.', 'Id_Mueble' => 6, 'Id_Area_Origen' => 4, 'Id_Area_Destino' => 5],
            ['Id_mov' => 5, 'Fech_mov' => '2026-10-15 00:00:00', 'Tipo_mov' => 'baja', 'FechVal_mov' => '2026-10-16', 'Estado_mov' => 'baja', 'Observaciones_mov' => 'Equipo sin reparación posible; se envía a almacén para baja.', 'Id_Mueble' => 7, 'Id_Area_Origen' => 7, 'Id_Area_Destino' => null],
        ]);

        // El inventario se calcula con los muebles y resguardos anteriores.
        if (DB::table('inventario')->doesntExist()) {
            app(InventarioRepository::class)->sincronizarTodo();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     */
    private function llenarSiEstaVacia(string $tabla, array $filas): void
    {
        if (DB::table($tabla)->doesntExist()) {
            DB::table($tabla)->insert($filas);
        }
    }
}
