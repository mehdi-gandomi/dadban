<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (! Schema::hasTable('job_events')) {
            Schema::create('job_events', function (Blueprint $t) {
                $t->id(); $t->string('job')->index(); $t->string('queue')->nullable();
                $t->string('status')->index(); $t->unsignedInteger('attempts')->default(0);
                $t->text('error')->nullable(); $t->timestamps();
                $t->index(['status', 'created_at']);
            });
        }
    }
    public function down(): void { Schema::dropIfExists('job_events'); }
};
