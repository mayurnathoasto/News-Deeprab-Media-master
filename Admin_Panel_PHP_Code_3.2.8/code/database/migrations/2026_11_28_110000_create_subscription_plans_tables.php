<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Client CR #02: "Subscribe to Us" must show the available subscription plans.
 *
 * - tbl_subscription_plans:    plans managed from the admin panel.
 * - tbl_subscription_requests: a reader's request for a plan (followed up by the team;
 *                              online payment can be layered on later).
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'subscription-plan-list',
        'subscription-plan-create',
        'subscription-plan-edit',
        'subscription-plan-delete',
        'subscription-request-list',
        'subscription-request-edit',
        'subscription-request-delete',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('tbl_subscription_plans')) {
            Schema::create('tbl_subscription_plans', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('currency', 3)->default('INR');
                $table->unsignedInteger('duration')->default(1);
                $table->enum('duration_type', ['day', 'month', 'year', 'lifetime'])->default('month');
                $table->text('features')->nullable()->comment('One feature per line');
                $table->tinyInteger('is_popular')->default(0);
                $table->tinyInteger('status')->default(1)->comment('1-active, 0-inactive');
                $table->integer('row_order')->default(0)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tbl_subscription_requests')) {
            Schema::create('tbl_subscription_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('plan_id')->nullable()->constrained('tbl_subscription_plans')->nullOnDelete();
                $table->string('plan_name', 120)->comment('Snapshot of the plan name at request time');
                $table->decimal('plan_price', 10, 2)->default(0);
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('email', 191);
                $table->string('phone', 20)->nullable();
                $table->string('message', 500)->nullable();
                $table->enum('status', ['pending', 'contacted', 'subscribed', 'cancelled'])->default('pending')->index();
                $table->string('admin_note', 500)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }

        // Starter plans, created INACTIVE so nothing is shown publicly until the
        // team reviews names/prices in Admin > Subscriptions > Plans and activates them.
        if (DB::table('tbl_subscription_plans')->count() === 0) {
            $now = now();
            DB::table('tbl_subscription_plans')->insert([
                [
                    'name' => 'Monthly', 'description' => 'Full access, billed every month',
                    'price' => 99, 'currency' => 'INR', 'duration' => 1, 'duration_type' => 'month',
                    'features' => "Ad-free reading\nUnlimited articles\nDaily e-paper (eNews)\nBreaking news alerts",
                    'is_popular' => 0, 'status' => 0, 'row_order' => 1, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'name' => 'Half-Yearly', 'description' => 'Six months of full access',
                    'price' => 499, 'currency' => 'INR', 'duration' => 6, 'duration_type' => 'month',
                    'features' => "Everything in Monthly\nExclusive analysis & opinion\nWeekly newsletter",
                    'is_popular' => 1, 'status' => 0, 'row_order' => 2, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'name' => 'Yearly', 'description' => 'Best value, billed once a year',
                    'price' => 899, 'currency' => 'INR', 'duration' => 1, 'duration_type' => 'year',
                    'features' => "Everything in Half-Yearly\nE-paper archive access\nPriority support",
                    'is_popular' => 0, 'status' => 0, 'row_order' => 3, 'created_at' => $now, 'updated_at' => $now,
                ],
            ]);
        }

        $this->syncPermissions();
    }

    private function syncPermissions(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
        }

        $admin = Role::where('name', 'Admin')->where('guard_name', 'admin')->first();
        if ($admin) {
            $admin->givePermissionTo(self::PERMISSIONS);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_subscription_requests');
        Schema::dropIfExists('tbl_subscription_plans');

        if (Schema::hasTable('permissions')) {
            Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'admin')->delete();
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }
};
