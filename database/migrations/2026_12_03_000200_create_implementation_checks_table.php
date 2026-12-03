<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Checklist Implementasi Cabang: satu baris per butir yang sudah selesai.
        Schema::create('implementation_checks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained();
            $t->string('item_key', 40);
            $t->foreignId('done_by')->nullable()->constrained('users');
            $t->timestamp('done_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('implementation_checks');
    }
};
