<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_agreements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('terms_version', 20);
            $table->string('privacy_version', 20);
            $table->timestamp('accepted_at');
            $table->unique(['user_id', 'terms_version', 'privacy_version'], 'uq_user_agreements_versions');
            $table->foreign('user_id', 'fk_user_agreements_user')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_agreements');
    }
};
