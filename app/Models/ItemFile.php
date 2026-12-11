<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemFile extends Model
{
    protected $guarded = ['id'];

    public const KINDS = ['fulltext' => 'Naskah lengkap', 'abstract' => 'Abstrak & halaman depan', 'attachment' => 'Lampiran'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function humanSize(): string
    {
        return $this->size >= 1048576 ? number_format($this->size / 1048576, 1, ',', '.').' MB' : max(1, (int) round($this->size / 1024)).' KB';
    }
}
