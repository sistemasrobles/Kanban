<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles/permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles
        $adminRole      = Role::firstOrCreate(['name' => 'admin',      'guard_name' => 'web']);
        $supervisorRole = Role::firstOrCreate(['name' => 'supervisor', 'guard_name' => 'web']);
        $workerRole     = Role::firstOrCreate(['name' => 'worker',     'guard_name' => 'web']);

        // Create demo zones
        $zones = [
            ['name' => 'Zona Norte',   'code' => 'NORTE',   'description' => 'Área norte de operaciones', 'active' => true],
            ['name' => 'Zona Sur',     'code' => 'SUR',     'description' => 'Área sur de operaciones',   'active' => true],
            ['name' => 'Zona Este',    'code' => 'ESTE',    'description' => 'Área este de operaciones',  'active' => true],
            ['name' => 'Zona Oeste',   'code' => 'OESTE',   'description' => 'Área oeste de operaciones', 'active' => true],
            ['name' => 'Zona Central', 'code' => 'CENTRAL', 'description' => 'Área central',              'active' => true],
        ];

        foreach ($zones as $zone) {
            Zone::firstOrCreate(['code' => $zone['code']], $zone);
        }

        $zonaNorte   = Zone::where('code', 'NORTE')->first();
        $zonaSur     = Zone::where('code', 'SUR')->first();
        $zonaCentral = Zone::where('code', 'CENTRAL')->first();

        // Create admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@taskflow.com'],
            [
                'name'     => 'Administrador',
                'password' => bcrypt('password'),
                'active'   => true,
            ]
        );
        $admin->syncRoles([$adminRole]);

        // Create supervisor
        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@taskflow.com'],
            [
                'name'    => 'Supervisor Norte',
                'password' => bcrypt('password'),
                'zone_id' => $zonaNorte->id,
                'active'  => true,
            ]
        );
        $supervisor->syncRoles([$supervisorRole]);

        // Create supervisor 2
        $supervisor2 = User::firstOrCreate(
            ['email' => 'supervisor2@taskflow.com'],
            [
                'name'    => 'Supervisor Sur',
                'password' => bcrypt('password'),
                'zone_id' => $zonaSur->id,
                'active'  => true,
            ]
        );
        $supervisor2->syncRoles([$supervisorRole]);

        // Create workers
        $workers = [
            ['name' => 'Trabajador Uno',  'email' => 'worker1@taskflow.com', 'zone_id' => $zonaNorte->id],
            ['name' => 'Trabajador Dos',  'email' => 'worker2@taskflow.com', 'zone_id' => $zonaNorte->id],
            ['name' => 'Trabajador Tres', 'email' => 'worker3@taskflow.com', 'zone_id' => $zonaSur->id],
            ['name' => 'Trabajador Cuatro', 'email' => 'worker4@taskflow.com', 'zone_id' => $zonaSur->id],
        ];

        foreach ($workers as $workerData) {
            $worker = User::firstOrCreate(
                ['email' => $workerData['email']],
                array_merge($workerData, ['password' => bcrypt('password'), 'active' => true])
            );
            $worker->syncRoles([$workerRole]);
        }

        $this->command->info('Roles, zonas y usuarios demo creados.');
        $this->command->table(
            ['Usuario', 'Email', 'Contraseña', 'Rol'],
            [
                ['Administrador',   'admin@taskflow.com',       'password', 'admin'],
                ['Supervisor Norte','supervisor@taskflow.com',  'password', 'supervisor'],
                ['Supervisor Sur',  'supervisor2@taskflow.com', 'password', 'supervisor'],
                ['Trabajador Uno',  'worker1@taskflow.com',     'password', 'worker'],
                ['Trabajador Dos',  'worker2@taskflow.com',     'password', 'worker'],
            ]
        );
    }
}
