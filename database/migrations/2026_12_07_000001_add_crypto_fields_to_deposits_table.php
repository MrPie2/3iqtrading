<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('deposits')) {
            return;
        }

        Schema::table('deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('deposits', 'Payment_Method')) {
                $table->string('Payment_Method', 30)->nullable();
            }
            if (!Schema::hasColumn('deposits', 'Wallet_Address')) {
                $table->text('Wallet_Address')->nullable();
            }
            if (!Schema::hasColumn('deposits', 'Network')) {
                $table->string('Network', 100)->nullable();
            }
            if (!Schema::hasColumn('deposits', 'Transaction_Hash')) {
                $table->string('Transaction_Hash', 255)->nullable();
            }
            if (!Schema::hasColumn('deposits', 'Proof_Picture')) {
                $table->string('Proof_Picture', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('deposits')) {
            return;
        }

        Schema::table('deposits', function (Blueprint $table) {
            foreach (['Payment_Method', 'Wallet_Address', 'Network', 'Transaction_Hash', 'Proof_Picture'] as $column) {
                if (Schema::hasColumn('deposits', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
