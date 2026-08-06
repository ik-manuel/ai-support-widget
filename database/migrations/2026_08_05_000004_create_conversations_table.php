<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_id')->constrained('widgets')->cascadeOnDelete();
            $table->char('session_uuid', 36);
            $table->string('visitor_name', 120)->nullable();
            $table->string('visitor_email', 190)->nullable();
            $table->string('page_url', 500)->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamps();

            $table->index('session_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
