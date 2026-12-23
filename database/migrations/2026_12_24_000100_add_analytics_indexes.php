<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin analytics counts rows in a date window across whole tables. These
 * indexes let the database range-scan the window instead of reading every row.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('property_views', function (Blueprint $table): void {
            $table->index('viewed_at', 'property_views_viewed_at_index');
        });

        Schema::table('inquiries', function (Blueprint $table): void {
            $table->index('created_at', 'inquiries_created_at_index');
        });

        Schema::table('visit_requests', function (Blueprint $table): void {
            $table->index('created_at', 'visit_requests_created_at_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index('created_at', 'users_created_at_index');
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->index('created_at', 'properties_created_at_index');
            $table->index('approved_at', 'properties_approved_at_index');
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->index('created_at', 'support_tickets_created_at_index');
        });

        Schema::table('property_reports', function (Blueprint $table): void {
            $table->index('created_at', 'property_reports_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('property_reports', function (Blueprint $table): void {
            $table->dropIndex('property_reports_created_at_index');
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropIndex('support_tickets_created_at_index');
        });

        Schema::table('properties', function (Blueprint $table): void {
            $table->dropIndex('properties_approved_at_index');
            $table->dropIndex('properties_created_at_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_created_at_index');
        });

        Schema::table('visit_requests', function (Blueprint $table): void {
            $table->dropIndex('visit_requests_created_at_index');
        });

        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropIndex('inquiries_created_at_index');
        });

        Schema::table('property_views', function (Blueprint $table): void {
            $table->dropIndex('property_views_viewed_at_index');
        });
    }
};
