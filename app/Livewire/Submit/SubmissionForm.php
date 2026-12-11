<?php

namespace App\Livewire\Submit;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Item;
use App\Models\ItemFile;
use App\Models\StudyProgram;
use App\Services\RepositoryService;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Formulir unggah karya: metadata, penulis & pembimbing, berkas, pilihan akses. */
class SubmissionForm extends Component
{
    use HandlesBusinessRules, WithFileUploads;

    public ?Item $item = null;

    public array $form = [
        'type' => 'skripsi', 'title' => '', 'title_en' => '', 'abstract' => '', 'abstract_en' => '', 'keywords' => '',
        'year' => '', 'study_program_id' => '', 'language' => 'id', 'pages' => '', 'publisher' => '', 'doi' => '',
        'license' => 'CC BY-NC 4.0', 'access' => 'open', 'embargo_until' => '',
    ];

    public array $authors = [['name' => '', 'identity_number' => '']];

    public array $advisors = [['name' => '', 'identity_number' => '']];

    public $fulltext = null;

    public $abstractFile = null;

    public array $attachments = [];

    public bool $originality = false;

    public function mount(?Item $item = null): void
    {
        $user = auth()->user();
        if ($item?->exists) {
            abort_unless($item->canManage($user), 403);
            $this->item = $item;
            $this->form = array_merge($this->form, $item->only(array_keys($this->form)));
            $this->form['keywords'] = implode(', ', $item->keywords ?? []);
            $this->form['embargo_until'] = $item->embargo_until?->toDateString() ?? '';
            foreach (['title_en', 'abstract_en', 'pages', 'publisher', 'doi', 'study_program_id'] as $k) {
                $this->form[$k] = (string) ($this->form[$k] ?? '');
            }
            $this->authors = $item->authors->map(fn ($a) => ['name' => $a->name, 'identity_number' => (string) $a->identity_number])->all() ?: $this->authors;
            $this->advisors = $item->advisors->map(fn ($a) => ['name' => $a->name, 'identity_number' => (string) $a->identity_number])->all() ?: $this->advisors;
        } else {
            abort_unless($user->can('repo.submit') || $user->can('repo.verify'), 403);
            $this->form['year'] = (string) now()->year;
            $this->form['study_program_id'] = (string) ($user->study_program_id ?? '');
            $this->form['type'] = $user->hasRole('dosen') ? 'artikel' : 'skripsi';
            $this->authors = [['name' => $user->name, 'identity_number' => (string) $user->identity_number]];
        }
    }

    public function addPerson(string $list): void
    {
        if (in_array($list, ['authors', 'advisors'], true) && count($this->$list) < 10) {
            $this->$list[] = ['name' => '', 'identity_number' => ''];
        }
    }

    public function removePerson(string $list, int $i): void
    {
        if (in_array($list, ['authors', 'advisors'], true)) {
            unset($this->$list[$i]);
            $this->$list = array_values($this->$list) ?: [['name' => '', 'identity_number' => '']];
        }
    }

    protected function rules(): array
    {
        return [
            'form.type' => ['required', 'in:'.implode(',', array_keys(Item::TYPES))],
            'form.title' => ['required', 'string', 'min:10', 'max:400'],
            'form.title_en' => ['nullable', 'string', 'max:400'],
            'form.abstract' => ['required', 'string', 'max:6000'],
            'form.abstract_en' => ['nullable', 'string', 'max:6000'],
            'form.keywords' => ['required', 'string', 'max:300'],
            'form.year' => ['required', 'integer', 'between:1980,'.(now()->year + 1)],
            'form.study_program_id' => ['nullable', 'exists:study_programs,id'],
            'form.language' => ['required', 'in:id,en'],
            'form.pages' => ['nullable', 'integer', 'between:1,2000'],
            'form.publisher' => ['nullable', 'string', 'max:200'],
            'form.doi' => ['nullable', 'string', 'max:120', 'regex:/^10\.\d{4,9}\/\S+$/'],
            'form.license' => ['required', 'in:'.implode(',', Item::LICENSES)],
            'form.access' => ['required', 'in:'.implode(',', array_keys(Item::ACCESS))],
            'form.embargo_until' => ['nullable', 'date'],
            'authors.*.name' => ['nullable', 'string', 'max:150'],
            'advisors.*.name' => ['nullable', 'string', 'max:150'],
            'fulltext' => ['nullable', 'file', 'mimes:pdf', 'max:'.config('kampus.max_upload_kb')],
            'abstractFile' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'attachments.*' => ['file', 'max:'.config('kampus.max_upload_kb'), 'mimes:pdf,zip,xlsx,csv,docx'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['form.title' => 'judul', 'form.abstract' => 'abstrak', 'form.keywords' => 'kata kunci', 'form.year' => 'tahun', 'form.doi' => 'DOI', 'fulltext' => 'naskah lengkap', 'abstractFile' => 'berkas abstrak', 'form.pages' => 'jumlah halaman'];
    }

    public function save(RepositoryService $service)
    {
        $this->validate();
        $item = $this->attempt(fn () => $service->save($this->item, auth()->user(), $this->form, $this->authors, $this->advisors, [
            'fulltext' => $this->fulltext, 'abstract' => $this->abstractFile, 'attachments' => $this->attachments,
        ]), 'Tersimpan.');
        if ($item) {
            $this->reset('fulltext', 'abstractFile', 'attachments');
            if (! $this->item) {
                return $this->redirectRoute('submissions.edit', $item, navigate: true);
            }
            $this->item = $item;
        }
    }

    public function submit(RepositoryService $service)
    {
        if (! $this->item) {
            $this->dispatch('notify', message: 'Simpan draf dulu.', type: 'error');

            return;
        }
        $this->save($service);
        if ($this->attempt(fn () => $service->submit($this->item->fresh(), auth()->user(), $this->originality), 'Karya diajukan. Pustakawan akan memverifikasi dalam 3 hari kerja.')) {
            return $this->redirectRoute('submissions.mine', navigate: true);
        }
    }

    public function removeFile(int $id, RepositoryService $service): void
    {
        $file = ItemFile::where('item_id', $this->item?->id)->findOrFail($id);
        $this->attempt(fn () => $service->removeFile($file, auth()->user()) ?? true, 'Berkas dihapus.');
    }

    public function render(RepositoryService $service)
    {
        $item = $this->item?->fresh('files');

        return view('livewire.submit.submission-form', [
            'current' => $item,
            'editable' => ! $item || $service->canEdit($item, auth()->user()),
            'isOwner' => ! $item || $item->submitter_id === auth()->id(),
            'programs' => StudyProgram::orderBy('name')->get()->pluck('full_name', 'id'),
            'finalWork' => in_array($this->form['type'], Item::FINAL_WORKS, true),
        ])->layout('components.layouts.app')->title($item ? 'Ubah karya' : 'Unggah karya');
    }
}
