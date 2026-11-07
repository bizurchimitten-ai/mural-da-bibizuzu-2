<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    public function test_backup_creates_consistent_copy_and_rotates(): void
    {
        $dir = storage_path('framework/testing/backup-test');
        File::deleteDirectory($dir);
        File::ensureDirectoryExists($dir);
        $db = $dir.'/database.sqlite';
        touch($db);

        config(['database.connections.sqlite.database' => $db]);
        app('db')->purge('sqlite');
        $this->artisan('migrate', ['--force' => true]);
        Donation::factory()->approved()->create();

        foreach (range(1, 3) as $i) {
            $this->travel(1)->seconds();
            $this->artisan('db:backup', ['--keep' => 2])->assertSuccessful();
        }

        $backups = File::glob($dir.'/backups/backup-*.sqlite');
        $this->assertCount(2, $backups);

        $copy = new \PDO('sqlite:'.end($backups));
        $this->assertSame(1, (int) $copy->query('select count(*) from donations')->fetchColumn());

        File::deleteDirectory($dir);
    }

    public function test_requests_from_proxy_use_forwarded_ip_and_https(): void
    {
        $this->get('/up', ['X-Forwarded-For' => '203.0.113.7', 'X-Forwarded-Proto' => 'https'])->assertOk();

        $this->assertSame('203.0.113.7', request()->ip());
        $this->assertTrue(request()->isSecure());
    }

    public function test_cloudflare_client_ip_wins_over_proxy_chain(): void
    {
        $this->get('/up', [
            'CF-Connecting-IP' => '198.51.100.23',
            'X-Forwarded-For' => '198.51.100.23, 172.70.1.1',
            'X-Forwarded-Proto' => 'https',
        ])->assertOk();

        $this->assertSame('198.51.100.23', request()->ip());
        $this->assertTrue(request()->isSecure()); // o HTTPS continua sendo reconhecido
    }

    public function test_invalid_cloudflare_header_is_ignored(): void
    {
        $this->get('/up', ['CF-Connecting-IP' => 'nao-e-ip', 'X-Forwarded-For' => '203.0.113.9'])->assertOk();

        $this->assertSame('203.0.113.9', request()->ip());
    }

    public function test_rendered_pages_have_no_html_comments(): void
    {
        $this->artisan('migrate');

        foreach (['/', '/painel/login'] as $url) {
            $this->assertStringNotContainsString('<!--', $this->get($url)->getContent(), $url);
        }

        $admin = User::factory()->create();
        foreach (['/painel', '/painel/doacoes'] as $url) {
            $html = $this->actingAs($admin)->get($url)->getContent();
            $this->assertStringNotContainsString('<!-- Livewire', $html, $url);
        }
    }

    public function test_health_check_route(): void
    {
        $this->get('/up')->assertOk();
    }
}
