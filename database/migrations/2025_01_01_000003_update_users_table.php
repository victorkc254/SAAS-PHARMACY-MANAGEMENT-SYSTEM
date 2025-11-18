<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->string('pin')->nullable()->after('password');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active')->after('pin');
            $table->boolean('is_owner')->default(false)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('is_owner');
            $table->string('last_login_ip')->nullable()->after('last_login_at');
            $table->json('settings')->nullable()->after('last_login_ip');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn([
                'branch_id', 'phone', 'avatar', 'pin', 'status',
                'is_owner', 'last_login_at', 'last_login_ip', 'settings', 'deleted_at'
            ]);
        });
    }
};
