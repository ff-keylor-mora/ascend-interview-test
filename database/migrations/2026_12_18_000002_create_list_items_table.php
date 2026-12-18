<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('list_items', function (Blueprint $table): void {
            $table->id();
            // unique → a product is on at most ONE list (need / dont_need).
            // cascadeOnDelete → deleting a product removes it from the lists.
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('list', ['need', 'dont_need'])->index();
            // false = "unchecked": kept in the admin list, hidden from the public page.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_items');
    }
};
