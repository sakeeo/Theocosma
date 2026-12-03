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
        Schema::create('media_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_asset_id')->constrained('media_assets')->restrictOnDelete();
            $table->string('usable_type', 191);
            $table->unsignedBigInteger('usable_id');
            $table->string('field_key', 191);
            $table->timestamps();

            $table->index(['usable_type', 'usable_id']);
            $table->unique(['usable_type', 'usable_id', 'field_key'], 'media_usages_unique_slot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_usages');
    }
};
