<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * One row: the organisation's display name and its PUBLIC key.
 * The private key never reaches the server.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->text('public_key')->nullable();        // base64 SPKI, RSA-OAEP 4096
            $table->string('key_fingerprint', 39)->nullable();
            $table->date('key_created_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_settings');
    }
};
