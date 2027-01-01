<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('usuarios')) {
            return;
        }

        Schema::create('usuarios', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->string('nome_usuario', 50);
            $table->string('email', 100)->unique();
            $table->string('senha', 255);
        });
    }

    public function down(): void
    {
        // Keep this table on rollback because it can contain users from the legacy app.
    }
};
