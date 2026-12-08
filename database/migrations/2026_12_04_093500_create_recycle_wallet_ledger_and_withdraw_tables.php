<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Single Wallet Ledger Table
        if (!Schema::hasTable('kp_wallet_transactions')) {
            Schema::create('kp_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('member_id')->nullable()->index();
                $table->unsignedBigInteger('bank_account_id')->nullable()->index();
                $table->string('tx_type', 40)->index(); // purchase, kiosk, withdraw_hold, withdraw_payout, withdraw_release, transfer_out, transfer_in, shop_order, adjustment
                $table->decimal('amount_delta', 12, 2)->default(0);
                $table->decimal('points_delta', 12, 2)->default(0);
                $table->decimal('balance_after', 12, 2)->default(0);
                $table->decimal('points_after', 12, 2)->default(0);
                $table->decimal('held_after', 12, 2)->default(0);
                $table->string('reference_type', 80)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('remark', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['reference_type', 'reference_id']);
            });
        }

        // 2. Withdraw Batches Table (if missing)
        if (!Schema::hasTable('kp_withdraw_batches')) {
            Schema::create('kp_withdraw_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->string('batch_no', 80)->unique();
                $table->date('cutoff_date');
                $table->date('payout_date');
                $table->unsignedInteger('total_requests')->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('in_review');
                $table->unsignedInteger('current_step_order')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 3. Extend kp_money_requests for hold/batch/proxy metadata
        if (Schema::hasTable('kp_money_requests')) {
            Schema::table('kp_money_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('kp_money_requests', 'hold_status')) {
                    $table->string('hold_status', 30)->default('none')->after('status');
                }
                if (!Schema::hasColumn('kp_money_requests', 'batch_id_fk')) {
                    $table->unsignedBigInteger('batch_id_fk')->nullable()->after('hold_status')->index();
                }
                if (!Schema::hasColumn('kp_money_requests', 'proxy_id_card')) {
                    $table->string('proxy_id_card', 30)->nullable()->after('proxy_name');
                }
                if (!Schema::hasColumn('kp_money_requests', 'proxy_relationship')) {
                    $table->string('proxy_relationship', 100)->nullable()->after('proxy_id_card');
                }
                if (!Schema::hasColumn('kp_money_requests', 'note')) {
                    $table->text('note')->nullable()->after('payout_date');
                }
            });
        }

        // 4. Add held_balance to kp_recycle_bank_members & kp_bank_accounts
        if (Schema::hasTable('kp_recycle_bank_members') && !Schema::hasColumn('kp_recycle_bank_members', 'held_balance')) {
            Schema::table('kp_recycle_bank_members', function (Blueprint $table) {
                $table->decimal('held_balance', 12, 2)->default(0)->after('balance');
            });
        }

        if (Schema::hasTable('kp_bank_accounts') && !Schema::hasColumn('kp_bank_accounts', 'held_balance')) {
            Schema::table('kp_bank_accounts', function (Blueprint $table) {
                $table->decimal('held_balance', 12, 2)->default(0)->after('balance');
            });
        }

        // 5. Align kp_sell_transactions & kp_sell_details org_id_fk
        if (Schema::hasTable('kp_sell_transactions')) {
            Schema::table('kp_sell_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('kp_sell_transactions', 'org_id_fk')) {
                    $table->unsignedBigInteger('org_id_fk')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('kp_sell_transactions', 'user_id_fk')) {
                    $table->unsignedBigInteger('user_id_fk')->nullable()->after('org_id_fk');
                }
            });
        }
        if (Schema::hasTable('kp_sell_details')) {
            Schema::table('kp_sell_details', function (Blueprint $table) {
                if (!Schema::hasColumn('kp_sell_details', 'org_id_fk')) {
                    $table->unsignedBigInteger('org_id_fk')->nullable()->after('id')->index();
                }
            });
        }

        // 6. Backfill existing recycle wallets so kp_recycle_bank_members & kp_bank_accounts agree
        if (Schema::hasTable('kp_recycle_bank_members') && Schema::hasTable('kp_bank_accounts')) {
            $members = DB::table('kp_recycle_bank_members')->get();
            foreach ($members as $m) {
                $acc = DB::table('kp_bank_accounts')
                    ->where('user_id', $m->user_id)
                    ->where('entity_type', 'recycle_bank')
                    ->first();

                if ($acc) {
                    $syncedBalance = max((float) $m->balance, (float) $acc->balance);
                    $syncedPoints = max((float) $m->total_points, (float) $acc->points);

                    DB::table('kp_recycle_bank_members')->where('id', $m->id)->update([
                        'balance'      => $syncedBalance,
                        'total_points' => $syncedPoints,
                    ]);
                    DB::table('kp_bank_accounts')->where('id', $acc->id)->update([
                        'balance' => $syncedBalance,
                        'points'  => $syncedPoints,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kp_wallet_transactions');
    }
};
