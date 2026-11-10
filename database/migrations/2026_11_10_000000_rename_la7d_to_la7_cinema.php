<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// La7d became La7 Cinema. The seeder upserts by tvg_slug, so without this the old
// "la7d" row would stay in the playlist next to the new "la7-cinema" one.
return new class extends Migration {
  public function up() {
    if ( !DB::table('channels')->where('tvg_slug', 'la7d')->exists()) {
      return;
    }

    // programs.channel_tvg_slug references channels.tvg_slug: insert the new row,
    // move the programs, then delete the old row
    $channel = (array)DB::table('channels')->where('tvg_slug', 'la7d')->first();
    unset($channel['id']);

    DB::transaction(function () use ($channel) {
      // The seeder may have created la7-cinema already: then only move the programs
      if ( !DB::table('channels')->where('tvg_slug', 'la7-cinema')->exists()) {
        DB::table('channels')->insert(array_merge($channel, [
          'name'     => 'La7 Cinema',
          'tvg_slug' => 'la7-cinema',
          'tvg_name' => 'La7 Cinema',
        ]));
      }
      DB::table('programs')->where('channel_tvg_slug', 'la7d')->update(['channel_tvg_slug' => 'la7-cinema']);
      DB::table('channels')->where('tvg_slug', 'la7d')->delete();
    });
  }

  public function down() {
    //
  }
};
