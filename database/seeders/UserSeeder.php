<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\Language;
use App\Enums\Currency;
use App\Models\User;
use App\Models\UserSettings;
use App\Models\Tenant;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. CREATE SUPER ADMIN (ADMIN role)
        // Only one super admin with full platform privileges
        $superAdmin = User::factory()->admin()->create([
            'username' => 'superadmin',
            'first_name' => 'System',
            'last_name' => 'Administrator',
            'email' => 'admin@exportpro.com',
        ]);

        // Create settings for super admin
        UserSettings::factory()->defaultSettings()->create([
            'user_id' => $superAdmin->id,
        ]);

        // 2. GET EXISTING TENANTS
        $tenants = Tenant::all();

        if ($tenants->count() > 0) {
            // 3. FOR EACH TENANT: CREATE ONE MANAGER + MULTIPLE ASSISTANTS
            foreach ($tenants as $tenant) {

                // Create exactly one MANAGER for this tenant (tenant owner)
                $manager = User::factory()->managerForTenant($tenant->id)->create([
                    'username' => 'manager_' . strtolower(str_replace([' ', '.', '-'], '_', $tenant->name)),
                    'first_name' => 'Manager',
                    'last_name' => ucfirst(strtolower($tenant->name)),
                    'email' => 'manager@' . strtolower(str_replace([' ', '.', '-'], '', $tenant->name)) . '.com',
                ]);

                // Create settings for manager
                UserSettings::factory()->defaultSettings()->create([
                    'user_id' => $manager->id,
                ]);

                // Create multiple ASSISTANTS for this tenant (created by the manager)
                $assistants = User::factory(3)->assistantForTenant($tenant->id)->create();

                // Create settings for each assistant
                foreach ($assistants as $assistant) {
                    UserSettings::factory()->create([
                        'user_id' => $assistant->id,
                    ]);
                }
            }
        }

        // 4. CREATE SOME SPECIFIC TEST USERS WITH DIFFERENT CONFIGURATIONS
        if ($tenants->count() > 0) {
            $firstTenant = $tenants->first();

            // English assistant with EUR currency
            $englishAssistant = User::factory()->assistantForTenant($firstTenant->id)->create([
                'username' => 'assistant_english_eur',
                'email' => 'assistant.english@' . strtolower(str_replace([' ', '.', '-'], '', $firstTenant->name)) . '.com',
                'first_name' => 'John',
                'last_name' => 'Smith',
            ]);

            UserSettings::factory()->withLanguage(Language::ENGLISH)->withCurrency(Currency::EUR)->create([
                'user_id' => $englishAssistant->id,
            ]);

            // French assistant with different settings
            $frenchAssistant = User::factory()->assistantForTenant($firstTenant->id)->create([
                'username' => 'assistant_french',
                'email' => 'assistant.french@' . strtolower(str_replace([' ', '.', '-'], '', $firstTenant->name)) . '.com',
                'first_name' => 'Pierre',
                'last_name' => 'Dubois',
            ]);

            UserSettings::factory()->withLanguage(Language::FRENCH)->withCurrency(Currency::EUR)->create([
                'user_id' => $frenchAssistant->id,
            ]);

            // Create an additional assistant in another tenant if available
            if ($tenants->count() > 1) {
                $secondTenant = $tenants->skip(1)->first();

                $multilingualAssistant = User::factory()->assistantForTenant($secondTenant->id)->create([
                    'username' => 'assistant_multilingual',
                    'email' => 'assistant.multilingual@' . strtolower(str_replace([' ', '.', '-'], '', $secondTenant->name)) . '.com',
                    'first_name' => 'Maria',
                    'last_name' => 'Garcia',
                ]);

                UserSettings::factory()->withLanguage(Language::ENGLISH)->withCurrency(Currency::USD)->create([
                    'user_id' => $multilingualAssistant->id,
                ]);
            }
        }

        $this->command->info('Users seeded successfully:');
        $this->command->info('- 1 Super Admin (ADMIN role) - no tenant');
        $this->command->info('- ' . $tenants->count() . ' Managers (MANAGER role) - one per tenant');
        $this->command->info('- ' . ($tenants->count() * 3 + 3) . ' Assistants (ASSISTANT role) - multiple per tenant');
    }
}
