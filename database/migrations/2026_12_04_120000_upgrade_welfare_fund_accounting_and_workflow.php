<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ensure welfare_configs has complete unified columns
        if (Schema::hasTable('welfare_configs')) {
            Schema::table('welfare_configs', function (Blueprint $table) {
                if (!Schema::hasColumn('welfare_configs', 'workflow_id')) {
                    $table->unsignedBigInteger('workflow_id')->nullable()->after('criteria_description');
                }
                if (!Schema::hasColumn('welfare_configs', 'contribution_fee_per_case')) {
                    $table->decimal('contribution_fee_per_case', 10, 2)->default(60.00)->after('workflow_id');
                }
                if (!Schema::hasColumn('welfare_configs', 'min_wallet_balance')) {
                    $table->decimal('min_wallet_balance', 12, 2)->default(300.00)->after('contribution_fee_per_case');
                }
                if (!Schema::hasColumn('welfare_configs', 'use_central_fund_subsidy')) {
                    $table->boolean('use_central_fund_subsidy')->default(true)->after('min_wallet_balance');
                }
                if (!Schema::hasColumn('welfare_configs', 'bulk_sale_profit_share_percent')) {
                    $table->decimal('bulk_sale_profit_share_percent', 5, 2)->default(100.00)->after('use_central_fund_subsidy');
                }
                if (!Schema::hasColumn('welfare_configs', 'recycle_deduction_model')) {
                    $table->string('recycle_deduction_model', 32)->default('proportional_deficit')->after('bulk_sale_profit_share_percent');
                }
                if (!Schema::hasColumn('welfare_configs', 'recycle_fixed_fee')) {
                    $table->decimal('recycle_fixed_fee', 10, 2)->default(30.00)->after('recycle_deduction_model');
                }
                if (!Schema::hasColumn('welfare_configs', 'non_recycle_model')) {
                    $table->string('non_recycle_model', 32)->default('fixed')->after('recycle_fixed_fee');
                }
                if (!Schema::hasColumn('welfare_configs', 'non_recycle_member_fee')) {
                    $table->decimal('non_recycle_member_fee', 10, 2)->default(90.00)->after('non_recycle_model');
                }
            });
        }

        // 2. Upgrade welfare_members with prepaid advance fund balance
        if (Schema::hasTable('welfare_members')) {
            Schema::table('welfare_members', function (Blueprint $table) {
                if (!Schema::hasColumn('welfare_members', 'prepaid_balance')) {
                    $table->decimal('prepaid_balance', 12, 2)->default(0.00)->after('status');
                }
                if (!Schema::hasColumn('welfare_members', 'total_contributed')) {
                    $table->decimal('total_contributed', 12, 2)->default(0.00)->after('prepaid_balance');
                }
            });
        }

        // 3. Upgrade welfare_payouts with voucher, payout channel, slip, and funding split
        if (Schema::hasTable('welfare_payouts')) {
            Schema::table('welfare_payouts', function (Blueprint $table) {
                if (!Schema::hasColumn('welfare_payouts', 'voucher_no')) {
                    $table->string('voucher_no', 50)->nullable()->after('status');
                }
                if (!Schema::hasColumn('welfare_payouts', 'payout_channel')) {
                    $table->string('payout_channel', 30)->default('cash')->after('voucher_no');
                }
                if (!Schema::hasColumn('welfare_payouts', 'beneficiary_bank_info')) {
                    $table->string('beneficiary_bank_info')->nullable()->after('payout_channel');
                }
                if (!Schema::hasColumn('welfare_payouts', 'transfer_slip_img')) {
                    $table->string('transfer_slip_img')->nullable()->after('beneficiary_bank_info');
                }
                if (!Schema::hasColumn('welfare_payouts', 'fund_subsidy_amount')) {
                    $table->decimal('fund_subsidy_amount', 12, 2)->default(0.00)->after('amount');
                }
                if (!Schema::hasColumn('welfare_payouts', 'member_collected_target')) {
                    $table->decimal('member_collected_target', 12, 2)->default(0.00)->after('fund_subsidy_amount');
                }
            });
        }

        // 4. Repair missing welfare_payout_logs table
        if (!Schema::hasTable('welfare_payout_logs')) {
            Schema::create('welfare_payout_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payout_id')->constrained('welfare_payouts')->onDelete('cascade');
                $table->foreignId('step_id')->nullable()->constrained('approval_workflow_steps')->onDelete('set null');
                $table->foreignId('action_by_user_id')->constrained('users')->onDelete('cascade');
                $table->string('status', 32); // submitted, approved, rejected, returned, paid
                $table->string('attachment_path')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        // 5. Repair missing welfare_contributions table or add missing columns
        if (!Schema::hasTable('welfare_contributions')) {
            Schema::create('welfare_contributions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('payout_id')->nullable()->constrained('welfare_payouts')->onDelete('cascade');
                $table->decimal('amount', 10, 2)->default(60.00);
                $table->string('payment_method', 32)->default('pending_deduct'); // auto_wallet, prepaid_fund, cash, transfer, pending_deduct
                $table->string('status', 32)->default('pending'); // pending, paid, exempted, waived
                $table->string('receipt_no', 50)->nullable();
                $table->unsignedBigInteger('collected_by')->nullable();
                $table->unsignedBigInteger('wallet_tx_id')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('slip_img')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['org_id_fk', 'status']);
                $table->index(['payout_id', 'user_id']);
            });
        } else {
            Schema::table('welfare_contributions', function (Blueprint $table) {
                if (!Schema::hasColumn('welfare_contributions', 'receipt_no')) {
                    $table->string('receipt_no', 50)->nullable()->after('status');
                }
                if (!Schema::hasColumn('welfare_contributions', 'collected_by')) {
                    $table->unsignedBigInteger('collected_by')->nullable()->after('receipt_no');
                }
                if (!Schema::hasColumn('welfare_contributions', 'wallet_tx_id')) {
                    $table->unsignedBigInteger('wallet_tx_id')->nullable()->after('collected_by');
                }
                if (!Schema::hasColumn('welfare_contributions', 'note')) {
                    $table->text('note')->nullable()->after('slip_img');
                }
            });
        }

        // 6. Central Welfare Fund Accounting Ledger
        if (!Schema::hasTable('welfare_fund_transactions')) {
            Schema::create('welfare_fund_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->string('tx_no', 50)->unique();
                $table->enum('direction', ['in', 'out']);
                $table->string('tx_type', 50)->index();
                // bulk_sale_profit, bulk_sale_adjust, member_prepaid_deposit, wallet_to_welfare_transfer,
                // contribution_cash, contribution_transfer, contribution_wallet_auto, contribution_prepaid_use,
                // fund_deposit, fund_withdraw, fund_transfer_internal, payout_disbursement
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_after', 14, 2)->default(0.00);
                $table->string('payment_method', 32)->default('cash'); // cash, bank_transfer, recycle_wallet, prepaid_balance, bulk_sale, system
                $table->string('reference_type', 60)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('slip_img')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('tx_date')->useCurrent();
                $table->timestamps();

                $table->index(['org_id_fk', 'reference_type', 'reference_id'], 'wft_org_ref_idx');
            });
        }

        // 7. Backfill any legacy kp_settings welfare_* keys into welfare_configs
        if (Schema::hasTable('kp_settings') && Schema::hasTable('welfare_configs')) {
            $orgIds = DB::table('kp_settings')->where('key_name', 'like', 'welfare_%')->distinct()->pluck('org_id_fk');
            foreach ($orgIds as $orgId) {
                $settings = DB::table('kp_settings')
                    ->where('org_id_fk', $orgId)
                    ->where('key_name', 'like', 'welfare_%')
                    ->pluck('key_value', 'key_name');

                $payload = [
                    'min_months_active'        => (int) ($settings['welfare_min_months_active'] ?? 6),
                    'min_total_weight'         => (int) ($settings['welfare_min_total_weight'] ?? 50),
                    'default_payout_amount'    => (float) ($settings['welfare_default_payout_amount'] ?? 5000),
                    'workflow_id'              => !empty($settings['welfare_workflow_id']) ? (int) $settings['welfare_workflow_id'] : null,
                    'min_wallet_balance'       => (float) ($settings['welfare_min_wallet_balance'] ?? 300),
                    'use_central_fund_subsidy' => filter_var($settings['welfare_use_central_fund_subsidy'] ?? true, FILTER_VALIDATE_BOOLEAN),
                    'recycle_deduction_model'  => $settings['welfare_recycle_deduction_model'] ?? 'proportional_deficit',
                    'recycle_fixed_fee'        => (float) ($settings['welfare_recycle_fixed_fee'] ?? 30),
                    'non_recycle_model'        => $settings['welfare_non_recycle_model'] ?? 'fixed',
                    'non_recycle_member_fee'   => (float) ($settings['welfare_non_recycle_member_fee'] ?? 90),
                    'updated_at'               => now(),
                ];

                $exists = DB::table('welfare_configs')->where('org_id_fk', $orgId)->exists();
                if ($exists) {
                    DB::table('welfare_configs')->where('org_id_fk', $orgId)->update($payload);
                } else {
                    $payload['org_id_fk'] = $orgId;
                    $payload['created_at'] = now();
                    DB::table('welfare_configs')->insert($payload);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('welfare_fund_transactions');
    }
};
