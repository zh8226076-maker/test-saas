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
        Schema::create('event_messages', function (Blueprint $table) {
            $table->string('id')->primary();
            // $table->ulidMorphs('model');
            $table->string('model_type');
            $table->string('model_id');
            $table->string('type')->comment('類型');
            $table->longText('value')->nullable()->comment('原始值');
            $table->longText('original_value')->nullable()->comment('原始值');
            $table->longText('parameter_value')->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0)->comment('排序');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_messages');
    }
};
