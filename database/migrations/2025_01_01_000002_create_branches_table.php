<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->default('Kenya');
            $table->string('currency')->default('KES');
            $table->string('timezone')->default('Africa/Nairobi');
            $table->string('tax_id')->nullable();
            $table->decimal('tax_rate', 5, 2)->default(16.00);
            $table->boolean('tax_inclusive')->default(true);
            $table->string('receipt_header')->nullable();
            $table->text('receipt_footer')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
