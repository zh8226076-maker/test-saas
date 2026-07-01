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
        Schema::create('bot_broadcasts', function (Blueprint $table) {
            $table->comment('廣播訊息');
            $table->string('id')->primary();
            $table->string('name');
            $table->longText('platform')->comment('廣播平台');
            $table->longText('criteria')->nullable()->comment('廣播條件');
            $table->timestamp('scheduled_at')->nullable()->comment('預定廣播時間');
            $table->timestamp('last_broadcast_at')->nullable()->comment('最後廣播時間');
            $table->string('status')->nullable()->comment('選單狀態 1.排程 | 2.運行中 | 3.已結束 | 4.草稿 | 6.暫停');
            $table->string('status_message')->nullable()->comment('狀態訊息');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_broadcasts');
    }
};
