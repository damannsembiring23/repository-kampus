<?php

namespace Tests\Feature;

use App\Models\Thesis;
use App\Models\User;
use App\Support\Navigation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Semua halaman terbuka tanpa error untuk setiap akun contoh, dengan data contoh lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['kampus.demo' => true]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_setiap_menu_terbuka_untuk_setiap_akun_contoh(): void
    {
        foreach (array_keys(config('kampus.quick_accounts')) as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user);
            foreach (Navigation::visibleFor($user) as $items) {
                foreach ($items as $item) {
                    $response = $this->followingRedirects()->get(route($item['route']));
                    $this->assertSame(200, $response->status(), "{$email} → {$item['route']}: ".($response->exception?->getMessage() ?? ''));
                }
            }
            $this->get('/dashboard')->assertOk();
        }
    }

    public function test_halaman_karya_dan_dokumen(): void
    {
        $lib = User::where('email', 'pustakawan@kampus.test')->first();
        foreach (\App\Models\Item::all() as $item) {
            $this->actingAs($lib)->get(route('submissions.edit', $item))->assertOk();
            if ($item->status === 'submitted') {
                $this->actingAs($lib)->get(route('library.review', $item))->assertOk();
            }
            if ($item->status === 'published') {
                $this->get(route('public.item', $item->slug))->assertOk();
            }
        }
        $mine = \App\Models\Item::where('submitter_id', User::where('email', 'mahasiswa@kampus.test')->value('id'))->first();
        $this->actingAs(User::where('email', 'mahasiswa@kampus.test')->first())->get(route('items.receipt', $mine))->assertOk();
        $this->actingAs($lib)->get(route('library.export'))->assertOk();
    }

    public function test_website_publik(): void
    {
        auth()->logout();
        $this->get('/')->assertOk()->assertSee('Baru terbit');
        $this->get('/telusur?q=umkm')->assertOk()->assertSee('UMKM');
        $this->get('/telusur?jenis=artikel&urut=unduhan')->assertOk();
        $this->get('/statistik')->assertOk()->assertSee('Paling banyak diunduh');
        $this->get('/verifikasi-unggah')->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/karya/');
    }
}
