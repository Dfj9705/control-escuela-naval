<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Usuarios
            'usuarios.ver',
            'usuarios.crear',
            'usuarios.editar',
            'usuarios.eliminar',

            // Roles
            'roles.ver',
            'roles.crear',
            'roles.editar',
            'roles.eliminar',

            // Permisos
            'permisos.ver',

            // Cadetes
            'cadetes.ver',
            'cadetes.crear',
            'cadetes.editar',
            'cadetes.eliminar',

            // Períodos académicos
            'periodos.ver',
            'periodos.crear',
            'periodos.editar',

            // Asignaciones
            'asignaciones.ver',
            'asignaciones.crear',
            'asignaciones.editar',

            // Expediente personal
            'mi_expediente.ver',

            // Catálogo disciplinario
            'faltas_disciplinarias.ver',

            // Sanciones disciplinarias
            'sanciones_disciplinarias.ver',
            'sanciones_disciplinarias.crear',
            'sanciones_disciplinarias.imprimir',
            'sanciones_disciplinarias.adjuntar',
            'sanciones_disciplinarias.confirmar',
            'sanciones_disciplinarias.anular',
            'sanciones_disciplinarias.ver_propias',

            'pelotones.ver',
            'pelotones.crear',
            'pelotones.editar',
            'pelotones.eliminar',
            'cadete_pelotones.asignar',
            'sanciones_disciplinarias.enviar_firma',
            'sanciones_disciplinarias.confirmar',
            'sanciones_disciplinarias.ver',

            'pruebas_fisicas_pafe.ver',

            'jornadas_pafe.ver',
            'jornadas_pafe.crear',

            'intentos_pafe.registrar',
            'intentos_pafe.confirmar',
            'intentos_pafe.imprimir',

            // Permisos delegables de Filament
            'asignaciones.promover',
            'cargos.crear',
            'cargos.editar',
            'cargos.ver',
            'grados.crear',
            'grados.editar',
            'grados.ver',
            'meritos_disciplinarios.anular',
            'meritos_disciplinarios.crear',
            'meritos_disciplinarios.ver',
            'oficiales.crear',
            'oficiales.editar',
            'oficiales.ver',
            'personas.crear',
            'personas.editar',
            'personas.ver',
            'promociones.crear',
            'promociones.editar',
            'promociones.ver',
            'reportes.ver',
            'cursos.ver',
            'cursos.crear',
            'cursos.editar',
            'pensums.ver',
            'pensums.crear',
            'pensums.editar',
            'ofertas_curso.ver',
            'ofertas_curso.editar',
            'ofertas_curso.crear',
            'inscripciones_curso.crear',
            'evaluaciones_curso.configurar',
            'consolidados_curso.revisar',
            'consolidados_curso.aprobar',
            'reportes_academicos.ver',

            'sanciones_disciplinarias.registrar_cumplimiento',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $roles = [
            'superadministrador',
            'administrador',
            'operador_cadetes',
            'consulta',
            'cadete',
            'jefatura_estudios',
            'operador_pafe',
            'comandancia_cadetes',
            'instructor',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        Role::findByName('superadministrador', 'web')
            ->syncPermissions(Permission::query()->where('guard_name', 'web')->get());

        // Cadete: consulta de su información
        Role::findByName('cadete', 'web')
            ->givePermissionTo([
                'mi_expediente.ver',
                'sanciones_disciplinarias.ver_propias',
            ]);

        // Administrador: consulta del catálogo
        Role::findByName('administrador', 'web')
            ->givePermissionTo([
                'faltas_disciplinarias.ver',
                'pelotones.ver',
                'pelotones.crear',
                'pelotones.editar',
                'cadete_pelotones.asignar',
                'sanciones_disciplinarias.enviar_firma',
                'sanciones_disciplinarias.confirmar',
                'sanciones_disciplinarias.ver',

            ]);

        // Operador: registro y gestión documental
        Role::findByName('operador_cadetes', 'web')
            ->givePermissionTo([
                'faltas_disciplinarias.ver',
                'sanciones_disciplinarias.ver',
                'sanciones_disciplinarias.crear',
                'sanciones_disciplinarias.imprimir',
                'sanciones_disciplinarias.adjuntar',
                'pelotones.ver',
                'pelotones.crear',
                'pelotones.editar',
                'cadete_pelotones.asignar',
                'sanciones_disciplinarias.enviar_firma',
                'sanciones_disciplinarias.confirmar',
                'sanciones_disciplinarias.ver',
                'sanciones_disciplinarias.registrar_cumplimiento',

            ]);

        Role::findByName('consulta', 'web')
            ->givePermissionTo([

                'pelotones.ver',

            ]);

        Role::findByName('jefatura_estudios', 'web')
            ->givePermissionTo([
                'cadetes.ver',
                'periodos.ver',
                'periodos.crear',
                'periodos.editar',
                'promociones.ver',
                'promociones.crear',
                'promociones.editar',
                'asignaciones.ver',
                'asignaciones.promover',
                'cursos.ver',
                'cursos.crear',
                'cursos.editar',
                'pensums.ver',
                'pensums.crear',
                'pensums.editar',
                'ofertas_curso.ver',
                'ofertas_curso.editar',
                'ofertas_curso.crear',
                'inscripciones_curso.crear',
                'evaluaciones_curso.configurar',
                'consolidados_curso.revisar',
                'consolidados_curso.aprobar',
                'reportes_academicos.ver',
            ]);

        Role::findByName('operador_pafe', 'web')
            ->givePermissionTo([
                'pruebas_fisicas_pafe.ver',
                'jornadas_pafe.ver',
                'jornadas_pafe.crear',
                'intentos_pafe.registrar',
            ]);

        Role::findByName('comandancia_cadetes', 'web')
            ->givePermissionTo([
                'pruebas_fisicas_pafe.ver',
                'jornadas_pafe.ver',
                'intentos_pafe.confirmar',
                'intentos_pafe.imprimir',
                'sanciones_disciplinarias.confirmar',
                'sanciones_disciplinarias.ver',
                'sanciones_disciplinarias.registrar_cumplimiento',
            ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
