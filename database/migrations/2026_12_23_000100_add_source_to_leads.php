<?php

use App\Support\LeadSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Enquiry source (Google Ads / Meta / Direct …). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('leads', 'source')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->string('source', 20)->nullable()->index();
                $table->string('campaign')->nullable();
                $table->text('landing_url')->nullable();
                $table->string('referrer', 500)->nullable();
            });
        }

        // Old enquiries: only the ones whose saved page address still carries an ad tag can be known.
        // The rest stay empty ("Not tracked") — calling them "Direct" would be a guess.
        DB::table('leads')->whereNull('source')->whereNotNull('page_url')->orderBy('id')->each(function ($lead) {
            if (LeadSource::params($lead->page_url)) {
                $s = LeadSource::detect($lead->page_url, '');
                DB::table('leads')->where('id', $lead->id)->update([
                    'source' => $s['source'], 'campaign' => $s['campaign'], 'landing_url' => $s['landing'],
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn(['source', 'campaign', 'landing_url', 'referrer']);
        });
    }
};
