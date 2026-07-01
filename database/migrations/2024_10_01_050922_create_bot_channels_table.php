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
        Schema::create('bot_channels', function (Blueprint $table) {
            $table->comment('機器人渠道');
            $table->string('id')->primary()->comment('渠道 ID');
            $table->string('parent_id')->nullable()->comment('父級渠道 ID');
            $table->string('platform')->comment('平台類型 LINE, FACEBOOK');
            $table->string('name')->nullable()->comment('渠道名稱');
            $table->string('picture_url')->nullable()->comment('渠道圖片');
            $table->string('status')->nullable()->comment('渠道狀態');
            $table->string('status_message')->nullable()->comment('渠道狀態訊息');
            $table->timestamps();
        });

        Schema::create('bot_channels_meta', function (Blueprint $table) {
            $table->comment('機器人渠道 Meta');
            $table->id();
            $table->string('bot_channel_id')->index();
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
        Schema::dropIfExists('bot_channels_meta');
        Schema::dropIfExists('bot_channels');
    }
};
