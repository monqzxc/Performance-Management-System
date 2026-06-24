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
        //pcr types. e.g. ocpr, dpcr, or ipcr
        Schema::create('pqm_pcrs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->morphs('pcrable');
            $table->softDeletes();
            $table->timestamps();
        });

        //pillar
        Schema::create('pcr_pillars', function (Blueprint $table) {
            $table->id();
            $table->string('pillar', 500);
            $table->softDeletes();
            $table->timestamps();
        });

        //kra
        Schema::create('pcr_areas', function (Blueprint $table) {
            $table->id();
            $table->string('key_area', 500);
            $table->foreignId('pillar_id')->references('id')->on('pcr_pillars')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });

        //paps
        Schema::create('pcr_activities', function (Blueprint $table) {
            $table->id();
            $table->string('activity', 2000);
            $table->foreignId('area_id')->references('id')->on('pcr_areas')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });


        //indicators
        Schema::create('pcr_indicators', function (Blueprint $table) {
            $table->id();
            $table->string('kpi', 3000);
            $table->softDeletes();
            $table->timestamps();
        });


        /**
         * Unique items per pcr
         * target
         * timeline
         * budget
         * accomplisment
         * verification
         */
        Schema::create('pcr_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->references('id')->on('pcr_indicators')->onDelete('cascade');
            $table->string('target', 500);
            $table->string('timeline', 200)->nullable();
            $table->string('budget', 10)->nullable();
            $table->string('accomplishment', 1000)->nullable();
            $table->string('verification', 1000)->nullable();
            $table->foreignId('activity_id')->references('id')->on('pcr_activities')->onDelete('cascade');
            $table->foreignId('pcr_id')->references('id')->on('pqm_pcrs')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });

        //for parent and child of indicator. essential for opcr to dpcr and/or ipcr
        Schema::table('pcr_details', function (Blueprint $table) {
            $table->foreignId('parent_indicator_id')->after('pcr_id')->nullable()->references('id')->on('pcr_details')->onDelete('cascade');
        });

        //standards
        Schema::create('pqm_standards', function (Blueprint $table) {
            $table->id();
            $table->integer('rate');
            $table->string('criterion', 100);
            $table->string('type', 5);
            $table->softDeletes();
            $table->timestamps();
        });

        //SPSMS of indicators
        Schema::create('pcr_indicator_standards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_details_id')->references('id')->on('pcr_details')->onDelete('cascade');
            $table->foreignId('standard_id')->references('id')->on('pqm_standards')->onDelete('cascade');
            // $table->string('type', 5);
            $table->softDeletes();
            $table->timestamps();
        });


        //rates in indicator
        Schema::create('pcr_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_details_id')->references('id')->on('pcr_details')->onDelete('cascade');
            $table->foreignId('standard_id')->references('id')->on('pqm_standards')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('pcr_timelines', function (Blueprint $table) {
            $table->id();
            $table->integer('month');
            $table->string('details', 2000)->nullable();
            $table->foreignId('indicator_details_id')->references('id')->on('pcr_details')->onDelete('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pcr_rates'); //rate of the indicator
        Schema::dropIfExists('pcr_indicator_standards'); //Indicator Standards
        Schema::dropIfExists('pcr_timelines'); //Timeline of the accomplishment
        Schema::dropIfExists('pcr_details'); //rate of the indicator
        Schema::dropIfExists('pcr_indicators'); //indicator of pcr
        Schema::dropIfExists('pcr_activities'); //PAPS
        Schema::dropIfExists('pcr_areas'); //KRA
        Schema::dropIfExists('pcr_pillars'); //Pillar

        Schema::dropIfExists('pqm_pcrs'); //OPCR, IPCR, and DPCR
        Schema::dropIfExists('pqm_standards'); //SPMS (Performance Standards (QET))


    }
};
