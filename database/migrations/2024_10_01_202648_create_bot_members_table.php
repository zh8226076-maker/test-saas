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
        Schema::create('bot_members', function (Blueprint $table) {
            $table->comment('機器人成員');
            $table->string('id')->primary();
            $table->string('channel_id')->nullable()->comment('機器人渠道 ID');
            $table->string('platform_user_id')->nullable()->comment('平台使用者 ID');
            $table->string('name')->comment('名稱');
            $table->string('display_name')->nullable()->comment('顯示名稱');
            $table->longText('picture_url')->nullable()->comment('頭像');
            $table->string('status')->nullable()->comment('狀態');
            $table->string('status_message')->nullable()->comment('狀態訊息');
            $table->timestamp('bot_paused_at')->nullable()->comment('機器人暫停時間');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bot_members_meta', function (Blueprint $table) {
            $table->comment('機器人成員 Meta');
            $table->id();
            $table->string('bot_member_id')->index();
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
        Schema::dropIfExists('bot_members_meta');
        Schema::dropIfExists('bot_members');
    }
};
