<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('status_detail')->nullable();
        });

        DB::table('projects')->select(['id', 'status'])->orderBy('id')->get()->each(function ($project) {
            $status = trim($project->status);

            if (preg_match('/^sudah selesai\b/i', $status)) {
                $detail = trim(preg_replace('/^sudah selesai\b\s*[,:\-]?\s*/i', '', $status));

                DB::table('projects')->where('id', $project->id)->update([
                    'status' => 'Selesai',
                    'status_detail' => $detail !== '' ? $detail : null,
                ]);
            } elseif (preg_match('/^on progres\b/i', $status)) {
                $detail = trim(preg_replace('/^on progres\b\s*[,:\-]?\s*/i', '', $status));

                DB::table('projects')->where('id', $project->id)->update([
                    'status' => 'On progres',
                    'status_detail' => $detail !== '' ? $detail : null,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::table('projects')->select(['id', 'status', 'status_detail'])->orderBy('id')->get()->each(function ($project) {
            if (in_array($project->status, ['Selesai', 'On progres'], true)) {
                $statusPrefix = $project->status === 'Selesai' ? 'Sudah selesai' : 'on progres';
                $status = $project->status_detail
                    ? $statusPrefix . ', ' . $project->status_detail
                    : $statusPrefix;

                DB::table('projects')->where('id', $project->id)->update(['status' => $status]);
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('status_detail');
        });
    }
};
