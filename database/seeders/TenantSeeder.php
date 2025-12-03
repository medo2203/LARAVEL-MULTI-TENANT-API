<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default active tenants
        Tenant::factory()->active()->create([
            'name' => 'ACME Corporation',
        ]);

        Tenant::factory()->active()->create([
            'name' => 'Global Trade Ltd',
        ]);

        Tenant::factory()->active()->create([
            'name' => 'Export Solutions Inc',
        ]);

        // Create additional test tenants with different statuses
        Tenant::factory(1)->active()->create();
    }
}
