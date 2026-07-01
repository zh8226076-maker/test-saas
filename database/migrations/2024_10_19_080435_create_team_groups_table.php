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
        Schema::create('team_groups', function (Blueprint $table) {
            $table->comment('團隊分組');
            $table->string('id')->primary();
            $table->unsignedInteger('_lft');
            $table->unsignedInteger('_rgt');
            $table->string('parent_id')->nullable();
            $table->string('name')->comment('名稱');
            $table->timestamps();
            $table->index(['_lft', '_rgt', 'parent_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('team_groups');
    }
};
