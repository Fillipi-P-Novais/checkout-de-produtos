<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->text('descricao');
            $table->unsignedInteger('preco_centavos');
            $table->string('moeda', 3)->default('BRL');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->unsignedInteger('quantidade');
            $table->string('nome_comprador');
            $table->string('email_comprador');
            $table->unsignedInteger('valor_centavos');
            $table->string('status', 40);
            $table->timestamps();
        });

        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('gateway_id')->nullable();
            $table->string('metodo', 20);
            $table->unsignedInteger('valor_centavos');
            $table->string('moeda', 3)->default('BRL');
            $table->string('status', 40);
            $table->text('codigo_pix')->nullable();
            $table->uuid('referencia')->unique();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('produtos');
    }
};
