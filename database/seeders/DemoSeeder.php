<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\ClientDashboard;
use App\Models\ClientDashboardEntitlement;
use App\Models\DashboardDefinition;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@drc-estudio.test'],
            [
                'name' => 'Admin Estudio',
                'password' => Hash::make('password'),
                'client_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles(['super_admin']);

        $client = Client::updateOrCreate(
            ['slug' => 'demo-sa'],
            [
                'name' => 'Cliente Demo SA',
                'cuit' => '30-71234567-8',
                'status' => 'active',
                'notes' => 'Cliente de demostración',
            ]
        );

        $clientUser = User::updateOrCreate(
            ['email' => 'cliente@demo.test'],
            [
                'name' => 'Usuario Cliente',
                'password' => Hash::make('password'),
                'client_id' => $client->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $clientUser->syncRoles(['client_admin']);

        $financiero = DashboardDefinition::where('code', 'financiero')->firstOrFail();

        $dashboard = ClientDashboard::updateOrCreate(
            [
                'client_id' => $client->id,
                'dashboard_definition_id' => $financiero->id,
            ],
            [
                'title' => 'Financiero — '.$client->name,
                'layout' => null,
                'is_active' => true,
            ]
        );

        ClientDashboardEntitlement::updateOrCreate(
            [
                'client_id' => $client->id,
                'client_dashboard_id' => $dashboard->id,
            ],
            [
                'is_active' => true,
                'starts_on' => now()->toDateString(),
                'ends_on' => null,
            ]
        );
    }
}
