<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('nama_project');
            $table->string('nama_tim_awal');
            $table->string('kontak_tim_awal')->nullable();
            $table->string('nama_tim_lanjutan')->nullable();
            $table->string('kontak_tim_lanjutan')->nullable();
            $table->string('status');
            $table->text('gdrive_link')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};