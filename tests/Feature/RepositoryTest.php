<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Livewire\Library\Review;
use App\Livewire\Submit\SubmissionForm;
use App\Models\Item;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\RepositoryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class RepositoryTest extends KampusTestCase
{
    private User $student;

    private User $librarian;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->student = $this->person('Nadia Putri Siregar', '2157201001', 'mahasiswa');
        $this->librarian = $this->person('Pustakawan', '0001', 'pustakawan');
    }

    private function person(string $name, string $number, string $role): User
    {
        $u = User::create(['name' => $name, 'email' => $number.'@kampus.test', 'identity_number' => $number, 'study_program_id' => StudyProgram::where('code', '57201')->value('id'), 'password' => 'Rahasia123', 'is_active' => true]);
        $u->assignRole($role);

        return $u;
    }

    private function pdf(string $name = 'naskah.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 500, 'application/pdf');
    }

    private function draft(array $over = []): Item
    {
        return app(RepositoryService::class)->save(null, $this->student, $over + [
            'type' => 'skripsi', 'title' => 'Sistem Informasi Peminjaman Alat Laboratorium', 'abstract' => str_repeat('Abstrak penelitian yang lengkap. ', 10),
            'keywords' => 'laravel, peminjaman, laboratorium', 'year' => 2026, 'study_program_id' => $this->student->study_program_id, 'access' => 'open', 'license' => 'CC BY-NC 4.0',
        ], [['name' => 'Nadia Putri Siregar', 'identity_number' => '2157201001']], [['name' => 'Sari Wulandari, M.T.I.']], ['fulltext' => $this->pdf(), 'abstract' => $this->pdf('abstrak.pdf')]);
    }

    public function test_mahasiswa_mengisi_formulir_dan_mengajukan(): void
    {
        $c = Livewire::actingAs($this->student)->test(SubmissionForm::class)
            ->assertSet('authors.0.name', 'Nadia Putri Siregar')
            ->set('form.title', 'Analisis Penerimaan E-Learning Menggunakan TAM')->set('form.abstract', 'Pendek')->set('form.keywords', 'tam, e-learning')
            ->set('advisors.0.name', '')->call('save')
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'wajib mencantumkan pembimbing'))
            ->set('advisors.0.name', 'Sari Wulandari, M.T.I.')->call('save')->assertRedirect();
        $item = Item::firstOrFail();
        $this->assertSame('draft', $item->status);
        $this->assertSame(['tam', 'e-learning'], $item->keywords);

        Livewire::actingAs($this->student)->test(SubmissionForm::class, ['item' => $item])
            ->set('originality', true)->call('submit')
            ->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'naskah lengkap (PDF)') && str_contains($p['message'], 'abstrak minimal 200') && str_contains($p['message'], 'minimal 3 kata kunci'));

        Livewire::actingAs($this->student)->test(SubmissionForm::class, ['item' => $item])
            ->set('form.abstract', str_repeat('Abstrak lengkap penelitian. ', 10))->set('form.keywords', 'tam, e-learning, pls-sem')
            ->set('fulltext', $this->pdf())->set('abstractFile', $this->pdf('abstrak.pdf'))
            ->call('submit')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'pernyataan keaslian'))
            ->set('originality', true)->call('submit')->assertRedirect(route('submissions.mine'));
        $this->assertSame('submitted', $item->fresh()->status);
        $this->assertSame(2, $item->files()->count());

        // Setelah diajukan pemilik tidak bisa mengubah.
        $this->expectExceptionMessage('hanya bisa diubah pustakawan');
        app(RepositoryService::class)->save($item->fresh(), $this->student, ['type' => 'skripsi', 'title' => 'x', 'abstract' => 'x', 'keywords' => 'a', 'year' => 2026, 'access' => 'open', 'study_program_id' => 1], [['name' => 'x']], [['name' => 'y']]);
    }

    public function test_embargo_dibatasi_dua_tahun(): void
    {
        $this->expectExceptionMessage('paling lama 2 tahun');
        $this->draft(['access' => 'embargo', 'embargo_until' => now()->addYears(3)->toDateString()]);
    }

    public function test_verifikasi_kemiripan_lalu_terbit_dengan_handle_dan_bukti(): void
    {
        $item = $this->draft();
        app(RepositoryService::class)->submit($item, $this->student, true);

        Livewire::actingAs($this->librarian)->test(Review::class, ['item' => $item])
            ->call('decide', 'approve')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'Centang semua'))
            ->set('checks', array_fill_keys(array_keys(Review::CHECKLIST), true))
            ->call('decide', 'approve')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'cek kemiripan'))
            ->set('similarity', '31.5')->call('decide', 'approve')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], '31,5% melebihi batas 25'))
            ->call('decide', 'revise')->assertDispatched('notify', fn ($n, $p) => str_contains($p['message'], 'Tulis catatan'))
            ->set('similarity', '12')->call('decide', 'approve')->assertRedirect(route('library.queue'));

        $item->refresh();
        $this->assertSame('published', $item->status);
        $this->assertSame('123456789/2026.0001', $item->handle);
        $this->assertNotNull($item->receipt_code);
        $this->assertStringContainsString('-'.$item->id, $item->slug);

        auth()->logout();
        $this->get(route('public.item', $item->slug))->assertOk()->assertSee('citation_title', false)->assertSee('Siregar, N. P. (2026)');
        $this->assertSame(1, $item->fresh()->views);
        $this->get(route('public.search', ['q' => 'peminjaman alat']))->assertOk()->assertSee($item->title);
        $this->get(route('public.search', ['q' => 'siregar']))->assertSee($item->title);
        $this->get(route('public.bibtex', $item->slug))->assertOk()->assertSee('@bachelorsthesis{nadia2026', false);
        $this->actingAs($this->student)->get(route('items.receipt', $item))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('public.verify', ['kode' => $item->receipt_code]))->assertSee('Bukti unggah asli');
    }

    public function test_akses_berkas_terbuka_sivitas_embargo_dan_hitungan_unduh(): void
    {
        $service = app(RepositoryService::class);
        $open = $this->draft();
        $service->submit($open, $this->student, true);
        $service->verify($open, $this->librarian, 'approve', null, 10);
        $file = $open->files()->where('kind', 'fulltext')->first();

        auth()->logout();
        $this->get(route('files.download', $file))->assertOk();
        $this->get(route('files.download', $file))->assertOk();
        $this->assertSame(1, $open->fresh()->downloads, 'Pengunjung yang sama dalam satu jam dihitung sekali');

        $open->update(['access' => 'campus']);
        $this->get(route('files.download', $file))->assertRedirect(route('login'));
        $other = $this->person('Lain', '2157201099', 'mahasiswa');
        $this->actingAs($other)->get(route('files.download', $file))->assertOk();

        $open->update(['access' => 'embargo', 'embargo_until' => now()->addMonth()->toDateString()]);
        $this->actingAs($other)->get(route('files.download', $file))->assertForbidden();
        $abstract = $open->files()->where('kind', 'abstract')->first();
        $this->actingAs($other)->get(route('files.download', $abstract))->assertOk();
        $this->actingAs($this->student)->get(route('files.download', $file))->assertOk();

        $this->travel(32)->days();
        $this->actingAs($other)->get(route('files.download', $file))->assertOk();
    }

    public function test_tarik_karya_menyembunyikan_dari_pencarian(): void
    {
        $service = app(RepositoryService::class);
        $item = $this->draft();
        $service->submit($item, $this->student, true);
        $service->verify($item, $this->librarian, 'approve', null, 5);
        $service->withdraw($item->fresh(), $this->librarian, 'Permintaan penulis');

        $this->get(route('public.search', ['q' => 'peminjaman']))->assertDontSee($item->title);
        $this->get(route('public.item', $item->slug))->assertOk()->assertSee('Karya ini telah ditarik');
        $this->get(route('files.download', $item->files()->first()))->assertForbidden();
    }

    public function test_draf_orang_lain_tidak_bisa_dibuka(): void
    {
        $item = $this->draft();
        $other = $this->person('Lain', '2157201099', 'mahasiswa');
        $this->actingAs($other)->get(route('submissions.edit', $item))->assertForbidden();
        $this->actingAs($this->librarian)->get(route('submissions.edit', $item))->assertOk();
        $this->actingAs($other)->get(route('files.download', $item->files()->first()))->assertForbidden();
        $this->actingAs($other)->get(route('library.queue'))->assertForbidden();
    }
}
