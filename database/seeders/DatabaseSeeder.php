<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'admin',
                'password' => Hash::make('password123'),
            ]
        );

        Project::create([
            'nama_project' => 'Bill Acceptor',
            'nama_tim_awal' => 'Polinema',
            'kontak_tim_awal' => 'wa.me/+6281556610208',
            'nama_tim_lanjutan' => 'Polije',
            'kontak_tim_lanjutan' => 'wa.me/+6285707308476',
            'status' => 'Selesai',
            'status_detail' => 'Potensi dikembangkan',
            'gdrive_link' => 'https://drive.google.com',
        ]);

        Project::create([
            'nama_project' => 'Bot Billing Admin Cleon',
            'nama_tim_awal' => 'Polinema',
            'kontak_tim_awal' => '083114400575',
            'nama_tim_lanjutan' => null,
            'kontak_tim_lanjutan' => null,
            'status' => 'On progres',
            'gdrive_link' => 'https://drive.google.com',
        ]);
    }
}