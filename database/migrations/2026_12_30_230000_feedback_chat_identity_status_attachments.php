<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conversations de retours : identité optionnelle, mails, statuts élargis, métadonnées de pièce jointe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feedback_threads', function (Blueprint $table): void {
            $table->boolean('user_notify_email')->default(false)->after('staff_unread_count');
            $table->boolean('staff_notify_email')->default(false)->after('user_notify_email');
        });

        Schema::table('feedback_messages', function (Blueprint $table): void {
            $table->boolean('show_identity')->default(false)->after('author_role');
            $table->string('attachment_disk', 32)->nullable()->after('attachment_name');
            $table->string('attachment_mime', 127)->nullable()->after('attachment_disk');
            $table->string('attachment_kind', 32)->nullable()->after('attachment_mime');
            $table->string('attachment_warning', 32)->nullable()->after('attachment_kind');
        });

        DB::table('feedback_threads')
            ->where('status', 'awaiting_user')
            ->update(['status' => 'awaiting_info']);

        DB::table('feedback_messages')->update(['show_identity' => true]);
    }

    public function down(): void
    {
        DB::table('feedback_threads')
            ->where('status', 'awaiting_info')
            ->update(['status' => 'awaiting_user']);

        Schema::table('feedback_messages', function (Blueprint $table): void {
            $table->dropColumn([
                'show_identity',
                'attachment_disk',
                'attachment_mime',
                'attachment_kind',
                'attachment_warning',
            ]);
        });

        Schema::table('feedback_threads', function (Blueprint $table): void {
            $table->dropColumn(['user_notify_email', 'staff_notify_email']);
        });
    }
};
