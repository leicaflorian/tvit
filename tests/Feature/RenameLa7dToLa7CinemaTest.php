<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\ChannelGroup;
use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RenameLa7dToLa7CinemaTest extends TestCase {
  use RefreshDatabase;

  private function runMigration(): void {
    $migration = include database_path("migrations/2026_11_10_000000_rename_la7d_to_la7_cinema.php");
    $migration->up();
  }

  private function insertLa7d(): void {
    $group = ChannelGroup::create(["name" => "La7", "slug" => "la7", "scrapper" => "SuperGuidaTv"]);

    DB::table("channels")->insert([
      "name"           => "La7d",
      "tvg_slug"       => "la7d",
      "tvg_name"       => "",
      "tvg_code"       => "254",
      "iptv_code"      => "LA7D",
      "logo_url_color" => "",
      "logo_url_light" => "",
      "dtt_num"        => 29,
      "group"          => "la7",
      "group_id"       => $group->id,
    ]);

    DB::table("programs")->insert([
      "title"            => "Film",
      "channel_tvg_slug" => "la7d",
      "start"            => now(),
      "end"              => now()->addHour(),
    ]);
  }

  public function test_renames_the_channel_and_keeps_its_programs(): void {
    $this->insertLa7d();

    $this->runMigration();

    $channel = Channel::where("tvg_slug", "la7-cinema")->first();
    $this->assertNotNull($channel);
    $this->assertSame("La7 Cinema", $channel->name);
    $this->assertSame("La7 Cinema", $channel->tvg_name);
    $this->assertSame(0, Channel::where("tvg_slug", "la7d")->count());
    $this->assertSame(1, $channel->programs()->count());
  }

  public function test_merges_into_la7_cinema_when_the_seeder_already_created_it(): void {
    $this->insertLa7d();
    $existing = (array)DB::table("channels")->where("tvg_slug", "la7d")->first();
    unset($existing["id"]);
    DB::table("channels")->insert(array_merge($existing, ["name" => "La7 Cinema", "tvg_slug" => "la7-cinema"]));

    $this->runMigration();

    $this->assertSame(1, Channel::where("tvg_slug", "la7-cinema")->count());
    $this->assertSame(0, Channel::where("tvg_slug", "la7d")->count());
    $this->assertSame(1, Channel::where("tvg_slug", "la7-cinema")->first()->programs()->count());
  }

  public function test_does_nothing_without_la7d(): void {
    $this->runMigration();

    $this->assertSame(0, Channel::count());
  }
}
