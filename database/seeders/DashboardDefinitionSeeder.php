<?php

namespace Database\Seeders;

use App\Models\DashboardDefinition;
use Illuminate\Database\Seeder;

class DashboardDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        DashboardDefinition::updateOrCreate(
            ['code' => 'financiero'],
            [
                'name' => 'Financiero',
                'description' => 'Ventas, cobranzas, pagos y bancos',
                'permission_name' => 'dashboard.financiero.view',
                'is_template' => true,
                'layout' => [
                    'widgets' => [
                        ['type' => 'kpi', 'key' => 'sales_total', 'title' => 'Ventas del período'],
                        ['type' => 'kpi', 'key' => 'collections_total', 'title' => 'Cobranzas del período'],
                        ['type' => 'kpi', 'key' => 'payments_total', 'title' => 'Pagos del período'],
                        ['type' => 'kpi', 'key' => 'bank_net', 'title' => 'Neto bancario'],
                    ],
                ],
            ]
        );

        DashboardDefinition::updateOrCreate(
            ['code' => 'impuestos'],
            [
                'name' => 'Impuestos',
                'description' => 'Obligaciones y vencimientos fiscales',
                'permission_name' => 'dashboard.impuestos.view',
                'is_template' => true,
                'layout' => [
                    'widgets' => [
                        ['type' => 'kpi', 'key' => 'tax_due_total', 'title' => 'Obligaciones pendientes'],
                        ['type' => 'table', 'key' => 'tax_obligations', 'title' => 'Vencimientos'],
                    ],
                ],
            ]
        );

        DashboardDefinition::updateOrCreate(
            ['code' => 'caja'],
            [
                'name' => 'Caja',
                'description' => 'Flujo de caja a 13 semanas',
                'permission_name' => 'dashboard.caja.view',
                'is_template' => true,
                'layout' => [
                    'widgets' => [
                        ['type' => 'table', 'key' => 'cash_13w', 'title' => 'Caja a 13 semanas'],
                    ],
                ],
            ]
        );
    }
}
