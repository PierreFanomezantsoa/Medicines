<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
{
    Schema::create('rendez_vous', function (Blueprint $table) {
        $table->id();

        $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
        $table->foreignId('medecin_id')->constrained()->cascadeOnDelete();

        $table->dateTime('date_rdv');
        $table->string('statut')->default('en attente');

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('rendez_vous');
    }
};
