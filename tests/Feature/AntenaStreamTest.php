<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AntenaStreamTest extends TestCase {

  private const ANTENA_1 = "https://live77cdn2.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k.m3u8";

  private const PLAYLIST = <<<M3U
#EXTM3U
#EXT-X-VERSION:3
#EXT-X-TARGETDURATION:10
#EXT-X-MEDIA-SEQUENCE:215499
#EXTINF:10.00000,
https://livebalancer02.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k_215499.ts
#EXTINF:10.00000,
https://livebalancer02.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k_215500.ts
M3U;

  public function test_serves_antena_1_playlist_with_segments_on_the_cdn_host(): void {
    // The balancer answers 404 without CORS headers to browser requests: point the segments
    // straight to the CDN host it redirects to, which allows cross-origin requests
    Http::fake([self::ANTENA_1 => Http::response(self::PLAYLIST)]);

    $response = $this->get("/antena/antena1/stream.m3u8")
      ->assertOk()
      ->assertHeader("Content-Type", "application/vnd.apple.mpegurl");

    $content = $response->getContent();

    $this->assertStringNotContainsString("livebalancer02.antenaplay.ro", $content);
    $this->assertStringContainsString("https://live77cdn2.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k_215499.ts", $content);
    $this->assertStringContainsString("#EXT-X-MEDIA-SEQUENCE:215499", $content);
  }

  public function test_answers_502_when_antena_1_playlist_fails(): void {
    Http::fake([self::ANTENA_1 => Http::response("", 403)]);

    $this->get("/antena/antena1/stream.m3u8")
      ->assertStatus(502);
  }

  public function test_answers_502_when_antena_1_playlist_is_unreachable(): void {
    Http::fake(function () {
      throw new ConnectionException("timeout");
    });

    $this->get("/antena/antena1/stream.m3u8")
      ->assertStatus(502);
  }

  public function test_still_redirects_the_other_antena_channels(): void {
    $this->get("/antena/comedy-play/stream.m3u8")
      ->assertRedirect("https://stream1.antenaplay.ro/live/ComedyPlay/playlist.m3u8");
  }

  public function test_answers_404_for_an_unknown_channel(): void {
    $this->get("/antena/unknown/stream.m3u8")
      ->assertNotFound();
  }
}
