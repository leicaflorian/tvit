<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\ChannelGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La7 Cinema's stream is served over plain http: IPTV players play it, browsers block it in the
 * https site. The site marks it, so users know why it may not start there.
 */
class IptvOnlyChannelsTest extends TestCase {
  use RefreshDatabase;

  protected function setUp(): void {
    parent::setUp();

    $group = ChannelGroup::create(["name" => "La7", "slug" => "la7", "scrapper" => "SuperGuidaTv"]);

    foreach ([["La7", "la7", 7], ["La7 Cinema", "la7-cinema", 29]] as [$name, $slug, $number]) {
      $channel = new Channel([
        "name"           => $name,
        "tvg_slug"       => $slug,
        "tvg_name"       => $name,
        "tvg_code"       => "0",
        "iptv_code"      => "",
        "logo_url_color" => "",
        "logo_url_light" => "",
        "dtt_num"        => $number,
        "group"          => "la7",
      ]);
      $channel->group_id = $group->id;
      $channel->save();
    }
  }

  public function test_json_list_marks_la7_cinema_as_iptv_only(): void {
    $this->getJson("/iptv/list.json")
      ->assertOk()
      ->assertJsonPath("0.tvg_slug", "la7")
      ->assertJsonPath("0.iptv_only", false)
      ->assertJsonPath("1.tvg_slug", "la7-cinema")
      ->assertJsonPath("1.iptv_only", true);
  }

  public function test_pro_tv_is_iptv_only(): void {
    // its HbbTV feed is MPEG-TS over plain http: browsers can't play it at all
    $this->assertTrue((new Channel(["tvg_slug" => "protv"]))->iptv_only);
  }

  public function test_m3u_list_keeps_la7_cinema_as_a_normal_channel(): void {
    // In IPTV players the stream plays: no mark in the playlist
    $content = $this->get("/iptv/list.m3u")->assertOk()->getContent();

    $this->assertStringContainsString('tvg-name="La7 Cinema" tvg-shift="" tvg-logo="" radio="" group-title="la7", La7 Cinema', $content);
    $this->assertStringContainsString("/la7/la7-cinema/stream.m3u8", $content);
  }
}
