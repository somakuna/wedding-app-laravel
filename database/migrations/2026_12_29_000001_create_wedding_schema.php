<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('wedding_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('number')->unique();
            $table->string('name', 100)->nullable();
            $table->string('shape', 20)->default('round');
            $table->unsignedSmallInteger('capacity');
            // Središte stola kao udio širine i visine dvorane (0-1).
            $table->decimal('position_x', 6, 5)->default(0.5);
            $table->decimal('position_y', 6, 5)->default(0.5);
            $table->unsignedSmallInteger('rotation')->default(0);
            $table->timestamps();
        });

        Schema::create('rsvps', function (Blueprint $table) {
            $table->id();
            $table->uuid('submission_token')->nullable()->unique();
            $table->string('contact_first_name', 80);
            $table->string('contact_last_name', 80);
            $table->boolean('attending')->index();
            $table->boolean('needs_room')->default(false);
            $table->unsignedSmallInteger('room_guests')->nullable();
            $table->text('admin_note')->nullable();
            $table->boolean('duplicate_dismissed')->default(false);
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
            $table->index(['contact_last_name', 'contact_first_name']);
        });

        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rsvp_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->foreignId('wedding_table_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guests');
        Schema::dropIfExists('rsvps');
        Schema::dropIfExists('wedding_tables');
        Schema::dropIfExists('settings');
    }
};
