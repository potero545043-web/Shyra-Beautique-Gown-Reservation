<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('customer_selfie_photo_path')->nullable()->after('government_id_photo_path');
            $table->string('identity_verification_status', 32)->default('pending')->index();
            $table->foreignId('identity_reviewer_id')->nullable()->after('identity_verification_status')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('identity_reviewed_at')->nullable();
            $table->text('identity_review_reason')->nullable();
            $table->timestamp('identity_consent_at')->nullable();
        });

        DB::table('reservations')->update(['identity_verification_status' => 'not_required']);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('identity_reviewer_id');
            $table->dropIndex(['identity_verification_status']);
            $table->dropColumn([
                'customer_selfie_photo_path',
                'identity_verification_status',
                'identity_reviewed_at',
                'identity_review_reason',
                'identity_consent_at',
            ]);
        });
    }
};
