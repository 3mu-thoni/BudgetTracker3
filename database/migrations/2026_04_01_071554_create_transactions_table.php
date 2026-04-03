<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
      Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('recurring_rule_id')->nullable();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('type', 10);
            $table->date('date');
            $table->string('attachment')->nullable();
            $table->timestamps();

            $table->foreign('user_id')
                  ->references('id')->on('users')
                  ->cascadeOnDelete();

                  $table->foreign('category_id')
                  ->references('id')->on('categories')
                  ->cascadeOnDelete();

            $table->foreign('recurring_rule_id')
                  ->references('id')->on('recurring_rules')
                  ->nullOnDelete();

            $table->index(['user_id', 'date']);
            $table->index(['user_id', 'type', 'date']);
            $table->index(['user_id', 'category_id', 'date']);

    });

    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
