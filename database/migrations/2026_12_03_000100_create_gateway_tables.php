<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedInteger('quota')->default(0);
            $table->unsignedInteger('max_devices')->default(1);
            $table->unsignedInteger('duration_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('password');
            $table->foreignId('package_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->unsignedInteger('quota')->default(0)->after('package_id');
            $table->timestamp('package_expires_at')->nullable()->after('quota');
            $table->string('account_token', 64)->nullable()->unique()->after('package_expires_at');
            $table->boolean('is_active')->default(true)->after('account_token');
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('gowa_id')->unique();
            $table->string('gowa_secret', 64);
            $table->string('token', 64)->unique();
            $table->string('phone')->nullable();
            $table->string('status')->default('disconnected');
            $table->string('webhook_url')->nullable();
            $table->boolean('autoreply_enabled')->default(true);
            $table->boolean('forward_group_messages')->default(false);
            $table->timestamp('connected_at')->nullable();
            $table->timestamps();
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('phone');
            $table->string('group_name')->nullable()->index();
            $table->json('variables')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'phone', 'group_name']);
        });

        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('message')->nullable();
            $table->string('url')->nullable();
            $table->string('filename')->nullable();
            $table->unsignedInteger('delay_min')->default(5);
            $table->unsignedInteger('delay_max')->default(15);
            $table->string('status')->default('running');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('broadcast_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('direction', 8)->default('out');
            $table->string('source', 16)->default('api');
            $table->string('target');
            $table->string('name')->nullable();
            $table->text('message')->nullable();
            $table->string('url')->nullable();
            $table->string('filename')->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('wa_message_id')->nullable()->index();
            $table->text('error')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('autoreplies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('keyword')->nullable();
            $table->string('match_type', 16)->default('exact');
            $table->text('reply');
            $table->string('url')->nullable();
            $table->boolean('only_private')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('hits')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autoreplies');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('broadcasts');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('devices');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('package_id');
            $table->dropColumn(['role', 'quota', 'package_expires_at', 'account_token', 'is_active']);
        });
        Schema::dropIfExists('packages');
    }
};
