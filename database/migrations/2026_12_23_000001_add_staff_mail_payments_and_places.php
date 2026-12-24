<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->decimal('lat', 10, 7)->nullable();
                $table->decimal('lng', 10, 7)->nullable();
                $table->unsignedInteger('location_accuracy')->nullable();
            });
        }
        Schema::table('orders', fn (Blueprint $table) => $table->string('payment_label', 60)->nullable());
        Schema::table('tickets', fn (Blueprint $table) => $table->boolean('is_unread')->default(false));
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete());

        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('to', 150);
            $table->string('subject');
            $table->string('kind', 20)->index();
            $table->boolean('is_sent')->default(false);
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });

        // Money the customer sends by hand: Nagad, Rocket, a bank account and so on.
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('number', 60);
            $table->string('kind', 60)->nullable();
            $table->text('instructions')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        // Each visit to a payment gateway. "reference" is ours, "gateway_id" is theirs.
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 20);
            $table->string('reference', 40)->unique();
            $table->string('gateway_id', 120)->nullable()->index();
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
        });

        // A shop that already sends codes by SMS keeps that login. Everyone else starts with email only.
        if (DB::table('settings')->where('key', 'sms_url')->whereNotNull('value')->where('value', '!=', '')->exists()) {
            DB::table('settings')->updateOrInsert(['key' => 'otp_enabled'], ['value' => '1']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_attempts');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('mail_logs');
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        Schema::table('tickets', fn (Blueprint $table) => $table->dropColumn('is_unread'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['lat', 'lng', 'location_accuracy', 'payment_label']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['lat', 'lng', 'location_accuracy']));
    }
};
