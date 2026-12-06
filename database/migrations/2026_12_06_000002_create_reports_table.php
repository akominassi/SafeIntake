<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Reports hold ciphertext only. There is no column for the category, the
 * description, the place, the IP address or the user agent: the schema
 * itself makes it impossible to store them in clear.
 *
 * Dates are kept to the day (no time) to make correlation with web server
 * logs harder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('lookup_id', 8)->unique();      // public half of the tracking code
            $table->string('code_hash');                   // Argon2id hash of the full tracking code
            $table->string('status', 16)->default('received');
            $table->string('key_fingerprint', 39);
            $table->text('wrapped_key');                   // AES key encrypted with the org public key
            $table->string('payload_iv', 24);
            $table->longText('payload_ciphertext');
            $table->string('attachment_iv', 24)->nullable();
            $table->unsignedInteger('attachment_size')->nullable(); // ciphertext size, for display
            $table->date('received_on');
            $table->date('status_changed_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
