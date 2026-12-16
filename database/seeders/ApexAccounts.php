<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApexAccounts extends Seeder
{
    // Only separately salted bcrypt digests are distributed for this demo.
    private const ACCOUNTS = [
        'student' => ['student', 'en', '$2y$12$VhqOtBpOZgPDb1DpThihk.R4n0ZXh8qr2rlkJM9hvaNnIFsgQ//xu'],
        'peer' => ['student', 'tj', '$2y$12$mdZpGZOVOuEohq30ySInAOD8xsO804mYTjjvuimNv/p6l0IbRvRxS'],
        'moderator' => ['moderator', 'ru', '$2y$12$3l2qPGAY/3QpHwyMbcW1velPH8eFli4BcfF7nSngaDrO/4IPeR2nW'],
        'admin' => ['admin', 'ru', '$2y$12$1WY4oFJX.7NpyOiPMumKKecwcEi0rTvEY/FaxrOo.rGRflGRxIFIy'],
    ];

    public function run(): void
    {
        if (config('app.railway_domain') !== 'student-qa-production.up.railway.app') {
            return;
        }

        DB::transaction(function () {
            // Keep changed addresses and closed accounts intact on subsequent restarts.
            if (! DB::table('platform_settings')->insertOrIgnore([
                'key' => 'apex_original_accounts_v2', 'value' => '1',
                'created_at' => now(), 'updated_at' => now(),
            ])) {
                return;
            }

            $upgrade = DB::table('platform_settings')->where('key', 'apex_original_accounts_v1')->exists();
            foreach (self::ACCOUNTS as $alias => [$role, $locale, $password]) {
                $email = $alias.'@example.com';
                if ($upgrade) {
                    $user = User::where('email', $email)->where('status', 'active')->where('role', $role)
                        ->whereIn('id', DB::table('account_events')->select('user_id')->where('event', 'apex_account_created'))
                        ->lockForUpdate()->first();
                    if ($user) {
                        DB::table('users')->where('id', $user->id)->update([
                            'password' => $password, 'remember_token' => null, 'updated_at' => now(),
                        ]);
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                        DB::table('password_reset_tokens')->where('email', $email)->delete();
                        $user->audit('password_changed');
                    }

                    continue;
                }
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

        $this->addThirdStudent();
    }

    public function addThirdStudent(): void
    {
        if (! app()->environment('local', 'testing') && config('app.railway_domain') !== 'student-qa-production.up.railway.app') {
            return;
        }

        DB::transaction(function () {
            // Existing installations already have the original accounts marker.
            if (! DB::table('platform_settings')->insertOrIgnore([
                'key' => 'apex_third_student_v1', 'value' => '1',
                'created_at' => now(), 'updated_at' => now(),
            ])) {
                return;
            }

            $email = 'farid@example.com';
            if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
                return;
            }

            User::create([
                'name' => 'Farid Karimov', 'email' => $email, 'role' => 'student',
                'locale' => 'tj', 'status' => 'active', 'password' => Str::random(48),
            ])->audit('apex_account_created');
        });
    }
}
