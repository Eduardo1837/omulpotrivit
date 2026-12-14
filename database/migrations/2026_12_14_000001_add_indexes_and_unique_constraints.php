<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->index(['status', 'is_featured', 'created_at'], 'listings_status_featured_created_idx');
            $table->index(['provider_id', 'status', 'is_featured'], 'listings_provider_status_featured_idx');
            $table->index(['category_id', 'status'], 'listings_category_status_idx');
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->index(['listing_id', 'status', 'endsAt'], 'promotions_listing_status_ends_idx');
            $table->index(['user_id', 'listing_id', 'status', 'endsAt'], 'promotions_user_listing_status_ends_idx');
        });

        Schema::table('promotion_plans', function (Blueprint $table) {
            $table->index(['is_deleted', 'is_hidden', 'price'], 'promotion_plans_active_price_idx');
            $table->index('name', 'promotion_plans_name_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unique('providerRef', 'payments_provider_ref_unique');
        });

        Schema::table('stat_events', function (Blueprint $table) {
            $table->index(['listing_id', 'eventType', 'created_at'], 'stat_events_listing_type_created_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'created_at'], 'notifications_user_created_idx');
            $table->index(['user_id', 'isRead'], 'notifications_user_read_idx');
        });

        Schema::table('listing_images', function (Blueprint $table) {
            $table->index(['listing_id', 'sort_order'], 'listing_images_listing_sort_idx');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->index(['listing_id', 'is_hidden', 'created_at'], 'reviews_listing_hidden_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropIndex('reviews_listing_hidden_created_idx');
        });

        Schema::table('listing_images', function (Blueprint $table) {
            $table->dropIndex('listing_images_listing_sort_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_created_idx');
            $table->dropIndex('notifications_user_read_idx');
        });

        Schema::table('stat_events', function (Blueprint $table) {
            $table->dropIndex('stat_events_listing_type_created_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_provider_ref_unique');
        });

        Schema::table('promotion_plans', function (Blueprint $table) {
            $table->dropIndex('promotion_plans_active_price_idx');
            $table->dropIndex('promotion_plans_name_idx');
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->dropIndex('promotions_listing_status_ends_idx');
            $table->dropIndex('promotions_user_listing_status_ends_idx');
        });

        Schema::table('listings', function (Blueprint $table) {
            $table->dropIndex('listings_status_featured_created_idx');
            $table->dropIndex('listings_provider_status_featured_idx');
            $table->dropIndex('listings_category_status_idx');
        });
    }
};
