<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users','display_name')) $t->string('display_name')->nullable();
            if (!Schema::hasColumn('users','avatar_path')) $t->string('avatar_path')->nullable();
            if (!Schema::hasColumn('users','operator_status')) $t->string('operator_status')->default('offline');
            if (!Schema::hasColumn('users','working_hours')) $t->string('working_hours')->nullable();
            if (!Schema::hasColumn('users','working_days')) $t->string('working_days')->nullable();
            if (!Schema::hasColumn('users','operator_welcome')) $t->string('operator_welcome')->nullable();
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(array_filter(['display_name','avatar_path','operator_status','working_hours','working_days','operator_welcome'], fn($c)=>Schema::hasColumn('users',$c)));
        });
    }
};
