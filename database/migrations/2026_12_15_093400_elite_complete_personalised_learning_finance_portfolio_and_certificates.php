<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pl_financial_charges', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrolment_id')->constrained('pl_enrolments')->restrictOnDelete();
            $table->foreignId('learning_plan_id')->nullable()->constrained('pl_learning_plans')->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('pl_courses')->nullOnDelete();
            $table->foreignId('learning_group_id')->nullable()->constrained('pl_learning_groups')->nullOnDelete();
            $table->foreignId('fee_invoice_id')->constrained('fee_invoices')->restrictOnDelete();
            $table->foreignId('fee_invoice_record_id')->unique()->constrained('fee_invoice_records')->restrictOnDelete();
            $table->string('charge_scope', 24)->default('programme');
            $table->string('billing_type', 24)->default('one_time');
            $table->unsignedSmallInteger('installment_number')->default(1);
            $table->unsignedSmallInteger('installment_count')->default(1);
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3)->default('NGN');
            $table->date('due_date');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['enrolment_id', 'charge_scope', 'course_id', 'learning_group_id', 'installment_number'], 'pl_charge_installment_unique');
            $table->index(['school_id', 'due_date'], 'pl_charge_school_due_idx');
        });

        Schema::create('pl_financial_support_awards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrolment_id')->constrained('pl_enrolments')->restrictOnDelete();
            $table->foreignId('financial_charge_id')->nullable()->constrained('pl_financial_charges')->nullOnDelete();
            $table->string('support_type', 24);
            $table->string('value_type', 16)->default('fixed');
            $table->unsignedBigInteger('amount_minor')->nullable();
            $table->unsignedSmallInteger('percentage_basis_points')->nullable();
            $table->string('sponsor_name')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status', 'support_type'], 'pl_support_school_status_idx');
        });

        Schema::create('pl_financial_support_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('financial_support_award_id');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('comment')->nullable();
            $table->json('snapshot');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->foreign('financial_support_award_id', 'pl_support_history_award_fk')->references('id')->on('pl_financial_support_awards')->restrictOnDelete();
        });

        Schema::create('pl_certificate_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('heading')->default('Certificate of Completion');
            $table->text('body_template');
            $table->string('signatory_name')->nullable();
            $table->string('signatory_title')->nullable();
            $table->json('completion_rules')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'name'], 'pl_certificate_template_school_name_unique');
        });

        Schema::create('pl_certificates', function (Blueprint $table): void {
            $table->id();
            $table->uuid('verification_id')->unique();
            $table->string('scope_key', 100)->unique();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrolment_id')->constrained('pl_enrolments')->restrictOnDelete();
            $table->foreignId('learning_plan_id')->constrained('pl_learning_plans')->restrictOnDelete();
            $table->foreignId('course_id')->nullable()->constrained('pl_courses')->restrictOnDelete();
            $table->foreignId('certificate_template_id')->constrained('pl_certificate_templates')->restrictOnDelete();
            $table->string('certificate_number', 80)->unique();
            $table->json('snapshot');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'issued_at'], 'pl_certificate_school_issued_idx');
        });

        Schema::table('student_portfolio_items', function (Blueprint $table): void {
            $table->foreignId('pl_learning_plan_id')->nullable()->after('subject_id')->constrained('pl_learning_plans')->nullOnDelete();
            $table->foreignId('pl_course_id')->nullable()->after('pl_learning_plan_id')->constrained('pl_courses')->nullOnDelete();
            $table->foreignId('pl_certificate_id')->nullable()->after('pl_course_id')->unique()->constrained('pl_certificates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_portfolio_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pl_certificate_id');
            $table->dropConstrainedForeignId('pl_course_id');
            $table->dropConstrainedForeignId('pl_learning_plan_id');
        });
        Schema::dropIfExists('pl_certificates');
        Schema::dropIfExists('pl_certificate_templates');
        Schema::dropIfExists('pl_financial_support_histories');
        Schema::dropIfExists('pl_financial_support_awards');
        Schema::dropIfExists('pl_financial_charges');
    }
};
