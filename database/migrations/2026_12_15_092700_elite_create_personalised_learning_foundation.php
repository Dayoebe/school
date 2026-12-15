<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_pathways', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->string('icon', 60)->default('fas fa-route');
            $table->string('colour', 20)->default('violet');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'is_active', 'sort_order']);
        });

        Schema::create('pl_programmes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('code', 40);
            $table->string('name', 180);
            $table->string('slug', 200);
            $table->string('summary', 500)->nullable();
            $table->longText('description');
            $table->longText('requirements')->nullable();
            $table->longText('expected_outcomes')->nullable();
            $table->json('delivery_methods')->nullable();
            $table->string('status', 20)->default('draft');
            $table->string('pricing_type', 20)->default('free');
            $table->decimal('price', 12, 2)->unsigned()->nullable();
            $table->string('currency', 3)->default('NGN');
            $table->unsignedInteger('capacity')->nullable();
            $table->dateTime('enrolment_opens_at')->nullable();
            $table->dateTime('enrolment_closes_at')->nullable();
            $table->boolean('requires_parent_consent')->default(true);
            $table->boolean('requires_coordinator_approval')->default(true);
            $table->boolean('requires_admin_approval')->default(false);
            $table->boolean('requires_financial_clearance')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'code']);
            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'status', 'enrolment_opens_at', 'enrolment_closes_at'], 'pl_programmes_availability_index');
            $table->index(['school_id', 'pricing_type']);
        });

        Schema::create('pl_programme_pathway', function (Blueprint $table): void {
            $table->foreignId('programme_id')->constrained('pl_programmes')->cascadeOnDelete();
            $table->foreignId('pathway_id')->constrained('pl_pathways')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['programme_id', 'pathway_id']);
        });

        Schema::create('pl_programme_class', function (Blueprint $table): void {
            $table->foreignId('programme_id')->constrained('pl_programmes')->cascadeOnDelete();
            $table->foreignId('my_class_id')->constrained('my_classes')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['programme_id', 'my_class_id']);
        });

        Schema::create('pl_programme_coordinator', function (Blueprint $table): void {
            $table->foreignId('programme_id')->constrained('pl_programmes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamps();

            $table->primary(['programme_id', 'user_id']);
            $table->index(['user_id', 'assigned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_programme_coordinator');
        Schema::dropIfExists('pl_programme_class');
        Schema::dropIfExists('pl_programme_pathway');
        Schema::dropIfExists('pl_programmes');
        Schema::dropIfExists('pl_pathways');
    }
};
