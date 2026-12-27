<?php

use App\Notifications\AnnouncementPublished;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Link notifications to their announcement, so that deleting it also takes it back from everyone.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('announcement_id')->nullable()->constrained()->cascadeOnDelete();
        });

        foreach (DB::table('announcements')->get(['id', 'title', 'created_at']) as $announcement) {
            DB::table('notifications')
                ->where('type', AnnouncementPublished::class)
                ->where('created_at', $announcement->created_at)
                ->where('data->title', $announcement->title)
                ->update(['announcement_id' => $announcement->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('announcement_id');
        });
    }
};
