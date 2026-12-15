<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReleaseSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_configured_ingress_can_set_https_and_neither_can_replace_the_host(): void
    {
        TrustProxies::at(['192.0.2.10']);
        $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443', 'X-Forwarded-Host' => 'other.invalid']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.9'])
            ->get('http://school.example/dashboard')->assertRedirect('http://school.example/login');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get('http://school.example/dashboard')->assertRedirect('https://school.example/login');
    }

    public function test_production_session_attributes_and_private_disk_separation(): void
    {
        config(['session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax']);
        $response = $this->get('https://school.example/login')->assertOk();
        $cookie = collect($response->headers->getCookies())->firstWhere(fn ($cookie) => $cookie->getName() === config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        $this->assertNotContains(storage_path('app/private'), config('filesystems.links'));
    }

    public function test_storage_review_flags_demo_accounts_without_disclosing_identity_or_changing_status(): void
    {
        $disk = Storage::fake('local');
        config([
            'filesystems.disks.local.root' => $disk->path(''),
            'filesystems.links' => [public_path('storage') => storage_path('framework/testing')],
        ]);
        $user = User::factory()->create(['email' => 'admin@example.com', 'role' => 'admin']);
        $this->artisan('apex:preflight')->expectsOutputToContain('Active demo identities')
            ->expectsOutputToContain('private attachment directory')
            ->doesntExpectOutputToContain($user->email)->assertFailed();
        $this->assertSame('active', $user->fresh()->status);
    }
}
