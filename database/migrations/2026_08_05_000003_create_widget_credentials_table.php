<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widget_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('widget_id')->constrained('widgets')->cascadeOnDelete();
            $table->string('provider', 30);
            $table->text('api_key_enc');
            $table->timestamps();

            $table->unique(['widget_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widget_credentials');
    }
};
