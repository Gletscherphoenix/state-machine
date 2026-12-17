<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('state_machine_items', function (Blueprint $table): void {
            $table->id();
            $table->string('status')->nullable();
            $table->string('review_status')->nullable();
            $table->unsignedTinyInteger('priority')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('state_machine_items');
    }
};
