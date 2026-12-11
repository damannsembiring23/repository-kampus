@use('App\Support\Format')
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8">@include('pdf.partials.style')<style>body { font-size: 10.5pt; line-height: 1.5; } p { margin: 0 0 3mm; text-align: justify; }</style></head>
<body>
@include('pdf.partials.kop')
<h1 class="center" style="text-decoration: underline;">SURAT KETERANGAN UNGGAH KARYA ILMIAH</h1>
<p class="center small">Nomor: {{ $i->handle }}</p>
<p>Perpustakaan {{ $campus['name'] }} menerangkan bahwa karya ilmiah berikut telah diunggah, diverifikasi, dan diterbitkan di repositori institusi:</p>
<table class="grid" style="margin: 0 0 3mm 8mm; width: auto;">
    <tr><td style="width: 42mm;">Nama</td><td>: <span class="bold">{{ $i->authors->pluck('name')->implode(', ') }}</span></td></tr>
    <tr><td>NIM</td><td>: {{ $i->authors->pluck('identity_number')->filter()->implode(', ') }}</td></tr>
    <tr><td>Program studi</td><td>: {{ $i->studyProgram?->full_name }}</td></tr>
    <tr><td>Jenis karya</td><td>: {{ $i->typeLabel() }} ({{ $i->year }})</td></tr>
    <tr><td>Judul</td><td>: {{ $i->title }}</td></tr>
    <tr><td>Pembimbing</td><td>: {{ $i->advisors->pluck('name')->implode('; ') }}</td></tr>
    <tr><td>Akses berkas</td><td>: {{ $i->accessLabel() }}</td></tr>
    <tr><td>Alamat permanen</td><td>: {{ $i->url() }}</td></tr>
</table>
<p>Surat keterangan ini dapat digunakan sebagai salah satu syarat bebas pustaka dan pendaftaran wisuda.</p>
<table style="margin-top: 8mm;">
    <tr>
        <td style="width: 40mm; vertical-align: bottom;"><img src="{{ $qr }}" style="width: 28mm; height: 28mm;" alt=""><div class="small muted">Kode: {{ $i->receipt_code }}</div></td>
        <td></td>
        <td style="width: 70mm; text-align: center; vertical-align: bottom;">
            {{ Format::longDate($i->published_at) }}<br>Pustakawan pemeriksa
            <div style="height: 16mm;"></div>
            <span class="bold">{{ $i->verifier?->name }}</span>
        </td>
    </tr>
</table>
<p class="small muted" style="margin-top: 6mm;">Keaslian surat dapat diperiksa di {{ $verifyUrl }}</p>
</body>
</html>
