<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE payment_intents DROP CHECK payment_intents_amount_check, CHANGE COLUMN amount_minor amount DECIMAL(19,4) NOT NULL, ADD CONSTRAINT payment_intents_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE payment_attempts DROP CHECK payment_attempts_amount_check, CHANGE COLUMN amount_minor amount DECIMAL(19,4) NOT NULL, ADD CONSTRAINT payment_attempts_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE payment_transactions DROP CHECK payment_transactions_amount_check, CHANGE COLUMN amount_minor amount DECIMAL(19,4) NOT NULL, ADD CONSTRAINT payment_transactions_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE payment_refunds DROP CHECK payment_refunds_amount_check, CHANGE COLUMN amount_minor amount DECIMAL(19,4) NOT NULL, ADD CONSTRAINT payment_refunds_amount_check CHECK (amount > 0)');
        DB::statement('ALTER TABLE reconciliation_items DROP CHECK reconciliation_expected_amount_check, DROP CHECK reconciliation_actual_amount_check, CHANGE COLUMN expected_amount_minor expected_amount DECIMAL(19,4) NULL, CHANGE COLUMN actual_amount_minor actual_amount DECIMAL(19,4) NULL, ADD CONSTRAINT reconciliation_expected_amount_check CHECK (expected_amount is null or expected_amount >= 0), ADD CONSTRAINT reconciliation_actual_amount_check CHECK (actual_amount is null or actual_amount >= 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE reconciliation_items DROP CHECK reconciliation_expected_amount_check, DROP CHECK reconciliation_actual_amount_check, CHANGE COLUMN expected_amount expected_amount_minor BIGINT NULL, CHANGE COLUMN actual_amount actual_amount_minor BIGINT NULL, ADD CONSTRAINT reconciliation_expected_amount_check CHECK (expected_amount_minor is null or expected_amount_minor >= 0), ADD CONSTRAINT reconciliation_actual_amount_check CHECK (actual_amount_minor is null or actual_amount_minor >= 0)');
        DB::statement('ALTER TABLE payment_refunds DROP CHECK payment_refunds_amount_check, CHANGE COLUMN amount amount_minor BIGINT NOT NULL, ADD CONSTRAINT payment_refunds_amount_check CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE payment_transactions DROP CHECK payment_transactions_amount_check, CHANGE COLUMN amount amount_minor BIGINT NOT NULL, ADD CONSTRAINT payment_transactions_amount_check CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE payment_attempts DROP CHECK payment_attempts_amount_check, CHANGE COLUMN amount amount_minor BIGINT NOT NULL, ADD CONSTRAINT payment_attempts_amount_check CHECK (amount_minor > 0)');
        DB::statement('ALTER TABLE payment_intents DROP CHECK payment_intents_amount_check, CHANGE COLUMN amount amount_minor BIGINT NOT NULL, ADD CONSTRAINT payment_intents_amount_check CHECK (amount_minor > 0)');
    }
};
