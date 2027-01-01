<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users',function(Blueprint $table){$table->timestamp('phone_verified_at')->nullable()->after('phone');});
        Schema::create('otp_challenges',function(Blueprint $table){
            $table->id();$table->string('phone',20)->index();$table->string('code_hash');
            $table->timestamp('expires_at')->index();$table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('consumed_at')->nullable();$table->timestamps();$table->index(['phone','consumed_at','id']);
        });
    }
    public function down(): void { Schema::dropIfExists('otp_challenges');Schema::table('users',function(Blueprint $table){$table->dropColumn('phone_verified_at');}); }
};
