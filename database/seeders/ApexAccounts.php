<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApexAccounts extends Seeder
{
    // Independent random passwords for this deployment. Only bcrypt digests are distributed.
    private const ACCOUNTS = [
        'student' => ['student', 'en', '$2y$12$bONlsl1JTGEazKgcPlB/8eX2AhjcxlEVj.6ZaeypsKTkas.kR6VIq'],
        'peer' => ['student', 'tj', '$2y$12$eOvaCB4eRJFVmvC8hjiwkufhhDejfgYjdYkwYZUET1dwZBuL6Reyu'],
        'moderator' => ['moderator', 'ru', '$2y$12$N3aeOvM/aj7eVImO/7G0guKO.JqFVy.7.4gp8aKRH7Fgn4x.f4UoW'],
        'admin' => ['admin', 'ru', '$2y$12$/uLpLBRhYHQWFeR1l7pmAuUFr1PTjO6YEjjUETEhOXvEltQq8SzlK'],
    ];

    public function run(): void
    {
        if (config('app.railway_domain') !== 'student-qa-production.up.railway.app') {
            return;
        }

        DB::transaction(function () {
            // Keep changed addresses and closed accounts intact on subsequent restarts.
            if (! DB::table('platform_settings')->insertOrIgnore([
                'key' => 'apex_original_accounts_v1', 'value' => '1',
                'created_at' => now(), 'updated_at' => now(),
            ])) {
                return;
            }

            foreach (self::ACCOUNTS as $alias => [$role, $locale, $password]) {
                $email = $alias.'@example.com';
                if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
                    continue;
                }
                // Import the existing digest verbatim, independent of the runtime bcrypt cost.
                $id = DB::table('users')->insertGetId([
                    'email' => $email, 'name' => 'Demo '.ucfirst($alias), 'role' => $role,
                    'locale' => $locale, 'password' => $password, 'status' => 'active',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                User::findOrFail($id)->audit('apex_account_created');
            }
        });
    }
}
