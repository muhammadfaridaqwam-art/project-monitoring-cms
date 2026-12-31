<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'nama_project',
        'nama_tim_awal',
        'kontak_tim_awal',
        'nama_tim_lanjutan',
        'kontak_tim_lanjutan',
        'status',
        'status_detail',
        'gdrive_link',
        'github_link',
    ];

    public function formatWaUrl(?string $kontak): ?string
    {
        if (! $kontak || $kontak === '-') {
            return null;
        }

        if (str_starts_with($kontak, 'http')) {
            return $kontak;
        }

        if (str_starts_with($kontak, 'wa.me/')) {
            return 'https://'.$kontak;
        }

        $clean = preg_replace('/[^0-9]/', '', $kontak);
        if (str_starts_with($clean, '0')) {
            $clean = '62'.substr($clean, 1);
        }

        return 'https://wa.me/'.$clean;
    }
}
