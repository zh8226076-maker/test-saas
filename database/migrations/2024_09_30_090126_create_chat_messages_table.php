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
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->comment('聊天訊息');
            $table->string('id')->primary()->comment('主鍵，唯一識別符用於排序');
            $table->string('mid')->index()->comment('用於識別訊息的唯一編號');
            $table->string('source_type')->nullable()->comment('來源類型: chatroom 或 webhook');
            $table->string('content_type')->nullable()->comment('內容類型: text, image, file 描述訊息內容的格式');
            $table->string('recipient_type')->comment('接收者類型，訊息的接收方類型');
            $table->string('recipient_id')->comment('接收者編號，訊息的接收方編號');
            $table->index(['recipient_type', 'recipient_id']);
            $table->string('sender_type')->nullable()->comment('發送者類型，訊息的發送方類型');
            $table->string('sender_id')->nullable()->comment('發送者編號，訊息的發送方編號');
            $table->index(['sender_type', 'sender_id']);
            /**
             * 訊息
             *
             * *範例*
             *
             * 1. 一般訊息
             *
             * $payload = [
             *     'type' => 'text',
             *     'text' => '您好',
             * ];
             */
            $table->longText('payload')->nullable()->comment('訊息內容，存儲訊息的具體文字或數據');
            $table->longText('raw_payload')->nullable()->comment('原始數據，存儲訊息的未處理格式');
            $table->string('status')->nullable()->comment('狀態: pending, sent, failed');
            $table->string('status_message')->nullable()->comment('狀態訊息，描述當前狀態的詳情');
            $table->timestamp('read_at')->nullable()->comment('已讀時間，訊息被讀取的時間');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('chat_messages_meta', function (Blueprint $table) {
            $table->comment('聊天訊息 Meta');
            $table->id();
            $table->string('chat_message_id')->index();
            $table->string('type')->nullable();
            $table->string('key')->index();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_messages_meta');
        Schema::dropIfExists('chat_messages');
    }
};
