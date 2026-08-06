<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widgets', function (Blueprint $table) {
            $table->id();
            $table->char('public_key', 32)->unique();
            $table->string('name', 120);
            $table->json('allowed_domains');
            $table->string('brand_color', 7)->default('#002147');
            $table->string('welcome_message', 500)->default('Hi! How can I help you today?');
            $table->text('system_prompt');
            $table->string('ai_provider', 30)->default('openai');
            $table->string('ai_model', 60)->default('gpt-4o-mini');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('rate_limit_per_min')->default(20);
            $table->boolean('show_pre_chat_form')->default(false);
            $table->enum('personality', ['professional', 'friendly', 'casual', 'custom'])->default('friendly');
            $table->text('personality_custom')->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->enum('position', ['left', 'right'])->default('right');
            $table->unsignedSmallInteger('retention_days_identified')->nullable()->default(30);
            $table->unsignedSmallInteger('retention_days_anonymous')->nullable()->default(50);
            $table->unsignedSmallInteger('context_window_messages')->default(10);
            $table->unsignedSmallInteger('max_messages_per_conversation')->default(50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widgets');
    }
};
