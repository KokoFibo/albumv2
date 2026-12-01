<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('member')->after('password');
            $t->string('status', 20)->default('active')->after('role');
            $t->unsignedBigInteger('quota_bytes')->default(53687091200)->after('status');
            $t->unsignedBigInteger('used_bytes')->default(0)->after('quota_bytes');
            $t->string('avatar_key')->nullable()->after('used_bytes');
            $t->timestamp('last_active_at')->nullable()->after('avatar_key');
        });

        Schema::create('photos', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('filename');
            $t->string('mime', 40);
            $t->unsignedBigInteger('size');
            $t->unsignedInteger('width');
            $t->unsignedInteger('height');
            $t->dateTime('taken_at')->nullable();
            $t->json('exif')->nullable();
            $t->decimal('lat', 10, 7)->nullable();   // private GPS, owner only
            $t->decimal('lng', 10, 7)->nullable();
            $t->string('variant_mime', 20)->default('image/webp');
            $t->string('original_key');
            $t->string('sm_key');
            $t->string('md_key');
            $t->string('lg_key');
            $t->unsignedInteger('sm_size')->default(0);
            $t->unsignedInteger('md_size')->default(0);
            $t->unsignedInteger('lg_size')->default(0);
            $t->text('lqip')->nullable();           // tiny blurred placeholder (data URI)
            $t->string('status', 10)->default('pending');   // pending | ready
            $t->softDeletes();
            $t->timestamps();
            $t->index(['user_id', 'status', 'deleted_at', 'taken_at']);
        });

        Schema::create('albums', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('description', 500)->nullable();
            $t->char('cover_photo_id', 26)->nullable();
            $t->timestamps();
        });

        Schema::create('album_photo', function (Blueprint $t) {
            $t->char('album_id', 26);
            $t->char('photo_id', 26);
            $t->unsignedInteger('position')->default(0);
            $t->timestamp('added_at')->useCurrent();
            $t->primary(['album_id', 'photo_id']);
            $t->foreign('album_id')->references('id')->on('albums')->cascadeOnDelete();
            $t->foreign('photo_id')->references('id')->on('photos')->cascadeOnDelete();
        });

        Schema::create('album_members', function (Blueprint $t) {
            $t->char('album_id', 26);
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 10)->default('viewer');   // viewer | editor
            $t->boolean('can_download')->default(false);
            $t->timestamps();
            $t->primary(['album_id', 'user_id']);
            $t->foreign('album_id')->references('id')->on('albums')->cascadeOnDelete();
        });

        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->char('photo_id', 26);
            $t->timestamp('created_at')->useCurrent();
            $t->primary(['user_id', 'photo_id']);
            $t->foreign('photo_id')->references('id')->on('photos')->cascadeOnDelete();
        });

        Schema::create('share_links', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->char('album_id', 26);
            $t->char('token_hash', 64)->unique();
            $t->boolean('allow_download')->default(false);
            $t->dateTime('expires_at');
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
            $t->foreign('album_id')->references('id')->on('albums')->cascadeOnDelete();
        });

        Schema::create('invitations', function (Blueprint $t) {
            $t->id();
            $t->string('email');
            $t->char('token_hash', 64)->unique();
            $t->unsignedBigInteger('quota_bytes');
            $t->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $t->dateTime('expires_at');
            $t->dateTime('accepted_at')->nullable();
            $t->dateTime('revoked_at')->nullable();
            $t->timestamps();
            $t->index('email');
        });

        Schema::create('app_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('value');
        });

        Schema::create('job_runs', function (Blueprint $t) {
            $t->id();
            $t->string('job', 40);
            $t->boolean('ok')->default(true);
            $t->json('summary')->nullable();
            $t->dateTime('started_at');
            $t->dateTime('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['job_runs', 'app_settings', 'invitations', 'share_links', 'favorites', 'album_members', 'album_photo', 'albums', 'photos'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'status', 'quota_bytes', 'used_bytes', 'avatar_key', 'last_active_at']);
        });
    }
};
