<?php

namespace Tests\Feature;

use App\Jobs\ScrapChannelsContent;
use App\Jobs\ScrapSingleChannel;
use App\Models\Channel;
use App\Models\ChannelGroup;
use Database\Seeders\ChannelGroupSeeder;
use Database\Seeders\ExtraChannelsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SportitaliaSolocalcioTest extends TestCase {
  use RefreshDatabase;

  public function test_redirects_solocalcio_to_its_playlist(): void {
    $this->get("/sportitalia/sportitalia-solocalcio/stream.m3u8")
      ->assertRedirect("https://distribution.sportitalialive.it/sportitalia/sisolocalcio_abr/playlist.m3u8");
  }

  public function test_seeds_solocalcio_in_the_sportitalia_group(): void {
    // SuperGuidaTV doesn't list it, so it comes from ExtraChannelsSeeder rather than config/channels
    $this->seed([ChannelGroupSeeder::class, ExtraChannelsSeeder::class]);

    $channel = Channel::where("tvg_slug", "sportitalia-solocalcio")->first();

    $this->assertNotNull($channel);
    $this->assertSame("Sportitalia Solocalcio", $channel->name);
    $this->assertSame("sportitalia", $channel->group);
    $this->assertSame(160, (int)$channel->dtt_num);
    $this->assertSame("0", (string)$channel->tvg_code);
    $this->assertStringContainsString("/channels/54/logo", $channel->logo_url_color);
  }

  public function test_scraping_skips_superguidatv_channels_without_an_id(): void {
    // no SuperGuidaTV page to read: the job would only fail every night
    $this->channel("Sportitalia", "sportitalia", "SuperGuidaTv", "sportitalia-solocalcio", "0");
    $this->channel("Sportitalia", "sportitalia", "SuperGuidaTv", "sportitalia", "54");
    // Antena has its own scraper, which doesn't need a SuperGuidaTV id
    $this->channel("Antena", "antena", "Antena", "antena1", "0");

    Queue::fake();

    (new ScrapChannelsContent())->handle();

    $scraped = collect(Queue::pushed(ScrapSingleChannel::class))
      ->map(fn(ScrapSingleChannel $job) => (fn() => $this->channel->tvg_slug)->call($job))
      ->sort()->values()->all();

    $this->assertSame(["antena1", "sportitalia"], $scraped);
  }

  private function channel(string $groupName, string $group, string $scrapper, string $slug, string $code): void {
    $channelGroup = ChannelGroup::firstOrCreate(["slug" => $group], ["name" => $groupName, "scrapper" => $scrapper]);

    $channel = new Channel([
      "name"           => $slug,
      "tvg_slug"       => $slug,
      "tvg_name"       => $slug,
      "tvg_code"       => $code,
      "iptv_code"      => "",
      "logo_url_color" => "",
      "logo_url_light" => "",
      "dtt_num"        => 1,
      "group"          => $group,
    ]);
    $channel->group_id = $channelGroup->id;
    $channel->save();
  }
}
