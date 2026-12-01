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
        Schema::create('internal_staff_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('school_settings')->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('username', 64);
            $table->string('internal_email')->unique();
            $table->string('status', 20)->default('active')->index();
            $table->boolean('must_change_password')->default(true);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'username']);
            $table->index(['school_id', 'status']);
        });

        Schema::table('school_settings', function (Blueprint $table): void {
            $table->string('internal_email_domain', 190)->nullable()->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table): void {
            $table->dropUnique(['internal_email_domain']);
            $table->dropColumn('internal_email_domain');
        });

        Schema::dropIfExists('internal_staff_accounts');
    }
};
