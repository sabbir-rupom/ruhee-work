<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mail_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('message_id', 255)->nullable()->index();
            $table->string('from_email', 255)->index();
            $table->string('from_name', 255)->nullable();
            $table->json('to_emails');
            $table->json('cc_emails')->nullable();
            $table->unsignedTinyInteger('recipient_count')->default(0);
            $table->string('subject', 200);
            $table->longText('content_html');
            $table->longText('content_text')->nullable();
            $table->string('status', 20)->default('failed')->index();
            $table->string('smtp_host', 191)->default('mail.ruhee.work');
            $table->unsignedSmallInteger('smtp_port')->default(465);
            $table->string('smtp_encryption', 20)->default('ssl');
            $table->text('error_message')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_deliveries');
    }
};
