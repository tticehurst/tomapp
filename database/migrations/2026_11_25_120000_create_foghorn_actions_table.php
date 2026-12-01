<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What tomapp has done through Foghorn: alerts, locks and schedules.
     *
     * Every Foghorn call goes out with tomapp's one API token, so Foghorn only
     * knows "tomapp" sent it. This table remembers which person did it and
     * where, which decides who may see, recall, unlock or change it.
     */
    public function up(): void
    {
        Schema::create('foghorn_actions', function (Blueprint $table) {
            $table->id();
            $table->string('kind');                  // alert | lock | schedule
            $table->string('foghorn_id')->index();   // the id Foghorn gave it
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->nullable();     // alert title, lock message, schedule name
            $table->string('target_type');           // rooms | computer | everyone
            $table->string('target_label');          // "Lab 1 and Lab 2", "LAB1-PC03 in Lab 1", "every computer"
            $table->json('room_ids')->nullable();    // the rooms it went to (or the computer's room)
            $table->string('computer')->nullable();  // the hostname, for one computer
            $table->timestamp('ends_at')->nullable();     // locks: when it lifts itself
            $table->timestamp('finished_at')->nullable(); // recalled, unlocked or deleted from tomapp
            $table->timestamps();

            $table->index(['kind', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foghorn_actions');
    }
};
