<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * APAR cycles, APARs, transfers, representations, login OTPs and the audit trail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apar_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();      // e.g. 2025-26
            $table->date('period_from');
            $table->date('period_to');
            $table->date('self_appraisal_due');
            $table->date('reporting_due');
            $table->date('reviewing_due');
            $table->date('admin_due');
            $table->boolean('reviewing_enabled')->default(true);
            $table->boolean('representation_enabled')->default(true);
            $table->unsignedSmallInteger('representation_days')->default(15);
            $table->string('reminder_days', 30)->default('7,2'); // days before a due date
            $table->string('status', 20)->default('draft');      // App\Enums\CycleStatus
            $table->timestamps();
        });

        Schema::create('apars', function (Blueprint $table) {
            $table->id();
            $table->char('reference', 36)->unique(); // UUID printed on the PDF (char for MariaDB 10.4 compatibility)
            $table->foreignId('apar_cycle_id')->constrained('apar_cycles')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('form_template_id')->constrained('form_templates')->restrictOnDelete();
            // Frozen copy of the form, grading parameters and grade bands at initiation,
            // so later edits to the template never change an APAR in progress.
            $table->longText('form_snapshot');
            // Employee details frozen at initiation (designation and office may change later)
            $table->string('employee_designation', 150);
            $table->string('employee_office', 150);
            $table->foreignId('reporting_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewing_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('stage', 20)->index();        // App\Enums\AparStage

            // Confidential content: all stored encrypted (Laravel "encrypted" casts) in TEXT columns.
            $table->longText('employee_data')->nullable();
            $table->longText('reporting_data')->nullable();
            $table->longText('reporting_grades')->nullable();
            $table->text('reporting_score')->nullable();
            $table->longText('reviewing_data')->nullable();
            $table->longText('reviewing_grades')->nullable();
            $table->text('reviewing_score')->nullable();
            $table->text('final_score')->nullable();
            $table->text('final_grade')->nullable();
            $table->text('return_remark')->nullable();   // last "returned" remark (shown to the person it went back to)

            $table->timestamp('self_submitted_at')->nullable();
            $table->timestamp('reporting_submitted_at')->nullable();
            $table->timestamp('reviewing_submitted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disclosed_at')->nullable();
            $table->date('representation_due')->nullable();
            $table->timestamp('finalised_at')->nullable();
            $table->string('pdf_path', 255)->nullable();
            $table->string('pdf_sha256', 64)->nullable()->index();
            $table->timestamp('last_reminded_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0); // optimistic lock against double submits
            $table->timestamps();

            $table->unique(['apar_cycle_id', 'employee_id']);
            $table->index(['reporting_officer_id', 'stage']);
            $table->index(['reviewing_officer_id', 'stage']);
        });

        Schema::create('apar_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apar_id')->constrained('apars')->cascadeOnDelete();
            $table->string('officer_role', 20);          // reporting | reviewing
            $table->foreignId('from_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending'); // App\Enums\TransferStatus
            $table->string('response_remark', 500)->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['to_user_id', 'status']);
            $table->index(['apar_id', 'status']);
        });

        Schema::create('representations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apar_id')->unique()->constrained('apars')->cascadeOnDelete();
            $table->longText('representation');          // encrypted
            $table->timestamp('submitted_at');
            $table->string('status', 20)->default('pending'); // pending | upheld | modified
            $table->longText('decision')->nullable();    // encrypted
            $table->text('revised_score')->nullable();   // encrypted
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('login_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'consumed_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 1000);
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('login_otps');
        Schema::dropIfExists('representations');
        Schema::dropIfExists('apar_transfers');
        Schema::dropIfExists('apars');
        Schema::dropIfExists('apar_cycles');
    }
};
