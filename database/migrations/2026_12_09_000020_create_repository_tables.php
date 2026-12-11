<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identity_number', 30)->nullable()->unique()->after('email');
            $table->foreignId('study_program_id')->nullable()->after('identity_number')->constrained()->nullOnDelete();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title', 400);
            $table->string('title_en', 400)->nullable();
            $table->text('abstract');
            $table->text('abstract_en')->nullable();
            $table->json('keywords');
            $table->unsignedSmallInteger('year');
            $table->foreignId('study_program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submitter_id')->constrained('users');
            $table->string('language', 5)->default('id');
            $table->unsignedSmallInteger('pages')->nullable();
            $table->string('publisher', 200)->nullable();
            $table->string('doi', 120)->nullable();
            $table->string('license', 30)->default('CC BY-NC 4.0');
            $table->string('access', 12)->default('open');
            $table->date('embargo_until')->nullable();
            $table->string('status', 12)->default('draft');
            $table->text('verification_note')->nullable();
            $table->decimal('similarity', 5, 2)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('slug', 200)->nullable()->unique();
            $table->string('handle', 40)->nullable()->unique();
            $table->string('receipt_code', 12)->nullable()->unique();
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamps();
            $table->index(['status', 'type', 'year']);
        });

        Schema::create('item_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('identity_number', 30)->nullable();
            $table->string('role', 12)->default('author');
            $table->unsignedTinyInteger('position')->default(1);
            $table->index('name');
        });

        Schema::create('item_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12);
            $table->string('label', 100);
            $table->string('path');
            $table->string('name');
            $table->unsignedInteger('size');
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamps();
        });

        Schema::create('download_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_file_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('download_logs');
        Schema::dropIfExists('item_files');
        Schema::dropIfExists('item_authors');
        Schema::dropIfExists('items');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('study_program_id');
            $table->dropColumn('identity_number');
        });
    }
};
