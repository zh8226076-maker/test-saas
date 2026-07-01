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
        Schema::create('bot_auto_replies', function (Blueprint $table) {
            $table->comment('自動回覆');
            $table->string('id')->primary();
            $table->string('name')->comment('名稱')->comment('快速插入的文字');
            $table->string('condition')->comment('條件');
            $table->longText('keywords')->nullable()->comment('關鍵字');
            $table->longText('actions')->nullable()->comment('動作事件');
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('排序');
            $table->string('status')->nullable()->comment('狀態');
            $table->string('status_message')->nullable()->comment('狀態訊息');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_auto_replies');
    }
};
