<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('notify_status', 12)->nullable(); // null = no email attempted, sent, failed
            $table->index(['read_at', 'created_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_messages')->default(false); // "email me new contact messages"
        });

        Schema::create('blocked_senders', function (Blueprint $table) {
            $table->id();
            $table->string('pattern', 190)->unique(); // see App\Support\SenderBlocklist
            $table->string('note', 190)->nullable();
            $table->timestamps();
        });

        // Starter list (visible and removable in Admin -> Message settings).
        $now = now();
        $defaults = [
            '*noreply*@' => 'Automated: no-reply', '*no-reply*@' => 'Automated: no-reply', '*no_reply*@' => 'Automated: no-reply',
            '*donotreply*@' => 'Automated: do-not-reply', '*do-not-reply*@' => 'Automated: do-not-reply',
            'mailer-daemon@' => 'Automated: mail system', 'postmaster@' => 'Automated: mail system', 'bounce*@' => 'Automated: bounces',
            '@mailinator.com' => 'Disposable mailbox', '@guerrillamail.com' => 'Disposable mailbox', '@10minutemail.com' => 'Disposable mailbox',
            '@yopmail.com' => 'Disposable mailbox', '@trashmail.com' => 'Disposable mailbox', '@sharklasers.com' => 'Disposable mailbox',
            '@tempmail.com' => 'Disposable mailbox',
        ];
        foreach ($defaults as $pattern => $note) {
            DB::table('blocked_senders')->insert(['pattern' => $pattern, 'note' => $note, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_senders');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notify_messages'));
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex(['read_at', 'created_at']);
            $table->dropColumn('notify_status');
        });
    }
};
