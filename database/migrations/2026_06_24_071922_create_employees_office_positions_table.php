<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('offices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->string('shortname', 100);
            $table->text('description')->nullable();
            $table->string('classification', 20)->nullable();
            $table->string('cluster', 10)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('offices', function (Blueprint $table) {
            $table->foreignId('parent_office')->after('cluster')->nullable()->references('id')->on('offices');
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('title', 300);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->foreignId('office')->references('id')->on('offices');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_id', 15);
            $table->foreignId('user_id')->unique()->nullable()->references('id')->on('users');
            $table->foreignId('position')->unique()->nullable()->references('id')->on('positions');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('employee_offices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->references('id')->on('employees');
            $table->foreignId('office_id')->references('id')->on('offices');
            $table->string('designation', 300)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
        });

        Schema::create('humans', function (Blueprint $table) {
            $table->id();
            $table->morphs('identifiable');
            $table->string('firstname', 50);
            $table->string('middlename', 50)->nullable();
            $table->string('middle_initial', 5)->nullable();
            $table->string('lastname', 50);
            $table->string('name_ext', 50)->nullable();
            $table->string('nickname', 50)->nullable();
            $table->longText('bio')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('sex', ['male', 'female'])->default('male');
            $table->string('civil_status', 30)->nullable();
            $table->double('height', [1, 2, true])->nullable();
            $table->double('weight', [3, 2, true])->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('humans');
        Schema::dropIfExists('employee_offices');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('offices');
    }
};
