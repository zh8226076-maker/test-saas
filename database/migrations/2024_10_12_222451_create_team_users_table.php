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
        Schema::create('team_users', function (Blueprint $table) {
            $table->comment('團隊成員');
            $table->string('id')->primary();
            $table->string('group_id')->nullable()->comment('群組 ID');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('invitation_code')->unique()->comment('邀請碼');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('team_users_meta', function (Blueprint $table) {
            $table->comment('團隊成員 Meta');
            $table->id();
            $table->string('team_user_id')->index();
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
        Schema::dropIfExists('team_users_meta');
        Schema::dropIfExists('team_users');
    }
};
