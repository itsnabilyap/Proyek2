<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengeluaran extends Model
{
    protected $table = 'pengeluaran';

    protected $fillable = ['tanggal', 'kategori_pengeluaran_id', 'deskripsi', 'nominal', 'lampiran', 'user_id'];

    protected $casts = ['tanggal' => 'datetime', 'nominal' => 'integer'];

    /** Folder lampiran (nota/struk): public/images/pengeluaran */
    public const FOLDER = 'images/pengeluaran';

    public function getLampiranUrlAttribute(): ?string
    {
        return $this->lampiran ? asset(self::FOLDER . '/' . $this->lampiran) : null;
    }

    public function getLampiranPdfAttribute(): bool
    {
        return str_ends_with(strtolower((string) $this->lampiran), '.pdf');
    }

    public function hapusLampiran(): void
    {
        if ($this->lampiran && is_file($f = public_path(self::FOLDER . '/' . $this->lampiran))) {
            @unlink($f);
        }
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPengeluaran::class, 'kategori_pengeluaran_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
