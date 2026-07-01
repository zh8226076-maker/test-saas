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
        Schema::create('bot_menus', function (Blueprint $table) {
            $table->comment('機器人選單');
            $table->string('id')->primary();
            $table->string('parent_id')->nullable();
            $table->string('platform')->nullable()->comment('平台');
            $table->string('type')->comment('類型');
            $table->string('name')->comment('名稱');
            $table->boolean('is_default')->default(false)->comment('預設選單');
            $table->dateTime('starts_at')->nullable()->comment('啟用時間');
            $table->dateTime('ends_at')->nullable()->comment('結束時間');
            $table->dateTime('published_at')->nullable()->comment('發佈時間');
            $table->string('status')->nullable()->comment('選單狀態 1.排程 | 2.運行中 | 3.已結束 | 4.草稿 | 6.暫停');
            $table->string('status_message')->nullable()->comment('狀態訊息');
            $table->timestamps();
        });

        Schema::create('bot_menus_meta', function (Blueprint $table) {
            $table->comment('機器人成員 Meta');
            $table->id();
            $table->string('bot_menu_id')->index();
            $table->string('type')->nullable();
            $table->string('key')->index();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_menu_has_channels', function (Blueprint $table) {
            $table->comment('機器人選單與渠道關聯');
            $table->string('menu_id')->comment('選單 ID');
            $table->string('channel_id')->comment('渠道 ID');
            $table->string('platform_id')->nullable()->comment('平台 ID');
            $table->string('status')->nullable()->comment('狀態');
            $table->string('status_message')->nullable()->comment('狀態訊息');
        });

        Schema::create('bot_menu_has_members', function (Blueprint $table) {
            $table->comment('機器人選單與成員關聯');
            $table->string('menu_id')->comment('選單 ID');
            $table->string('member_id')->comment('成員 ID');
            $table->string('binding_menu_id')->nullable()->comment('綁定選單 ID');
            $table->string('status')->nullable()->comment('狀態');
            $table->string('status_message')->nullable()->comment('狀態訊息');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_menu_has_members');
        Schema::dropIfExists('bot_menu_has_channels');
        Schema::dropIfExists('bot_menus_meta');
        Schema::dropIfExists('bot_menus');
    }
};
