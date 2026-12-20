<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Panel chat.
 *
 * A room is either a direct conversation between two users (owner and peer)
 * or a broadcast room an owner uses to reach every client at once. The two
 * live in one table because the message list, unread counts and search are
 * identical for both; only who may post differs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10); // direct | broadcast
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('peer_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('title', 80)->nullable();
            $table->boolean('replies_open')->default(true);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'last_message_at']);
            $table->index(['peer_id', 'last_message_at']);
        });

        // One direct room per pair, so a double-click cannot fork a conversation.
        DB::statement(
            "create unique index chat_rooms_direct_pair_idx on chat_rooms
             (least(owner_id, peer_id), greatest(owner_id, peer_id))
             where kind = 'direct'"
        );

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->boolean('is_system')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['room_id', 'id']);
        });

        Schema::create('chat_reads', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained('chat_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_id')->default(0);
            // The viewer's own lock: hides this room from anyone else using
            // the account. The other side of the room is unaffected.
            $table->boolean('locked')->default(false);

            $table->primary(['room_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            // Shown to clients instead of the username.
            $table->string('chat_name', 40)->nullable();
            $table->string('chat_pin_hash')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['chat_name', 'chat_pin_hash']));
        Schema::dropIfExists('chat_reads');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_rooms');
    }
};
