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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('status', 20)->default('pending')->index()->after('password');
            $table->string('locale', 2)->default('bn')->after('status');
            $table->text('bio')->nullable()->after('locale');
            $table->string('address')->nullable()->after('bio');
            $table->string('avatar_path')->nullable()->after('address');
            $table->timestamp('admin_verified_at')->nullable()->after('avatar_path');
            $table->timestamp('approved_at')->nullable()->after('admin_verified_at');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
            $table->text('status_reason')->nullable()->after('approved_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['approved_by']);
            $table->dropUnique(['phone']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'status',
                'locale',
                'bio',
                'address',
                'avatar_path',
                'admin_verified_at',
                'approved_at',
                'approved_by',
                'status_reason',
            ]);
        });
    }
};
