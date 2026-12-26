<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->charset('ascii')->collation(Schema::getConnection()->getDriverName() === 'mysql' ? 'ascii_bin' : null)->unique('uq_users_public_id');
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('username', 30)->unique('uq_users_username');
            $table->string('email', 254)->unique('uq_users_email');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->date('birth_date');
            $table->enum('gender', ['male', 'female']);
            $table->enum('status', ['active', 'suspended', 'deactivated', 'banned'])->default('active');
            $table->timestamp('created_at');
            $table->timestamp('updated_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
