<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Masters managed by Super Admin / Admin: offices, form templates, designations, users, grade bands.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('type', 30);            // App\Enums\OfficeType
            $table->string('city', 100)->nullable();
            $table->string('country', 100)->default('India');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('form_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable(); // FK added after users table
            $table->timestamps();
        });

        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('service_group', 10);    // App\Enums\ServiceGroup
            // Higher level = more senior. Used to check that RO/RVO are senior to the employee.
            $table->unsignedSmallInteger('level');
            $table->foreignId('form_template_id')->nullable()->constrained('form_templates')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('name', 150);
            $table->string('email', 191)->unique();
            $table->string('mobile', 16)->nullable();
            $table->string('role', 20)->default('employee'); // App\Enums\Role
            $table->foreignId('designation_id')->constrained('designations')->restrictOnDelete();
            $table->foreignId('office_id')->constrained('offices')->restrictOnDelete();
            $table->foreignId('default_reporting_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('default_reviewing_officer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('password')->nullable(); // null until the user sets it from the invite link
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->index(['is_active', 'role']);
        });

        Schema::table('form_templates', function (Blueprint $table) {
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_template_id')->constrained('form_templates')->cascadeOnDelete();
            $table->string('stage', 20);            // App\Enums\FieldStage
            $table->string('type', 20);             // App\Enums\FieldType
            $table->string('field_key', 50);
            $table->string('label', 300);
            $table->string('help_text', 500)->nullable();
            $table->boolean('is_required')->default(false);
            $table->json('options')->nullable();    // list of strings for select / radio / checkboxes
            $table->decimal('min_value', 14, 2)->nullable(); // number: min value; text: min length; checkboxes: min selections
            $table->decimal('max_value', 14, 2)->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
            $table->unique(['form_template_id', 'field_key']);
        });

        Schema::create('grading_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_template_id')->constrained('form_templates')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedTinyInteger('weight'); // percent; all sections of a template total 100
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });

        Schema::create('grading_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_section_id')->constrained('grading_sections')->cascadeOnDelete();
            $table->string('name', 200);
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });

        Schema::create('grade_bands', function (Blueprint $table) {
            $table->id();
            $table->string('label', 50)->unique();
            $table->decimal('min_score', 4, 2)->unique(); // inclusive lower bound on the 1–10 scale
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_bands');
        Schema::dropIfExists('grading_parameters');
        Schema::dropIfExists('grading_sections');
        Schema::dropIfExists('form_fields');
        Schema::table('form_templates', fn (Blueprint $t) => $t->dropForeign(['updated_by']));
        Schema::dropIfExists('users');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('form_templates');
        Schema::dropIfExists('offices');
    }
};
