<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SEO_TABLES = ['products', 'categories', 'brands', 'pages'];

    public function up(): void
    {
        // The code in the "forgotten password" email. Only its hash is kept.
        Schema::create('password_codes', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::table('mail_logs', fn (Blueprint $table) => $table->string('via', 40)->nullable());

        // The shop owner's own accounts and cards that customers send money to.
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20)->default('account');
            $table->string('bank_name', 80);
            $table->string('account_name', 100);
            $table->string('number', 40);
            $table->string('branch', 100)->nullable();
            $table->string('routing', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->string('sender', 60)->nullable()->change();
            $table->string('sent_to', 200)->nullable();
            $table->string('receipt')->nullable();
        });

        // Payment companies the shop does not know by itself, described by the admin.
        Schema::create('custom_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('logo')->nullable();
            $table->string('merchant_id', 200)->nullable();
            $table->text('password')->nullable();
            $table->text('headers')->nullable();
            $table->string('token_url', 500)->nullable();
            $table->text('token_body')->nullable();
            $table->string('token_path', 100)->nullable();
            $table->string('api_url', 500);
            $table->string('format', 10)->default('json');
            $table->text('body');
            $table->string('link_path', 100);
            $table->string('id_path', 100)->nullable();
            $table->string('check_url', 500);
            $table->string('check_method', 10)->default('post');
            $table->text('check_body')->nullable();
            $table->string('status_path', 100);
            $table->string('status_value', 100);
            $table->string('amount_path', 100);
            $table->string('reference_path', 100);
            $table->string('transaction_path', 100)->nullable();
            $table->boolean('is_active')->default(false);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });

        foreach (self::SEO_TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->string('meta_keywords', 500)->nullable();
                $table->string('focus_keyword', 100)->nullable();
                $table->string('canonical_url', 500)->nullable();
                $table->boolean('is_noindex')->default(false);
                if ($name === 'products') {
                    $table->string('image_alt', 200)->nullable();
                }
            });
        }
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->string('slug', 150)->unique();
            $table->string('image')->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content')->nullable();
            $table->string('meta_title', 100)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->string('focus_keyword', 100)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->boolean('is_noindex')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 250);
            $table->text('answer');
            $table->boolean('is_active')->default(true);
            $table->integer('sort')->default(0);
            $table->timestamps();
        });
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 190)->unique();
            $table->string('to_url', 500);
            $table->unsignedSmallInteger('code')->default(301);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
        });
        Schema::create('missing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('path', 190)->unique();
            $table->string('referrer', 250)->nullable();
            $table->unsignedInteger('hits')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['missing_pages', 'redirects', 'faqs', 'posts', 'custom_gateways', 'bank_accounts', 'password_codes'] as $table) {
            Schema::dropIfExists($table);
        }
        foreach (self::SEO_TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['meta_keywords', 'focus_keyword', 'canonical_url', 'is_noindex', ...($name === 'products' ? ['image_alt'] : [])]));
        }
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['sent_to', 'receipt']));
        Schema::table('mail_logs', fn (Blueprint $table) => $table->dropColumn('via'));
    }
};
