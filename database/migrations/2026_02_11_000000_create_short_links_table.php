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
        Schema::create('short_links', function (Blueprint $table) {
            $table->comment('短連結');
            $table->id();
            $table->string('short_code')->index()->unique()->comment('短碼');
            $table->text('original_url')->comment('原始 URL');
            $table->string('type')->index()->nullable()->comment('類型');
            $table->unsignedBigInteger('clicks')->default(0)->comment('點擊次數');
            $table->timestamp('expires_at')->index()->nullable()->comment('過期時間');
            $table->string('creator_type')->nullable()->comment('創建者類型（模型類別名稱）');
            $table->string('creator_id')->nullable()->comment('創建者 ID');
            $table->index(['creator_type', 'creator_id'], 'short_links_creator_index');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('short_links');
    }
};
