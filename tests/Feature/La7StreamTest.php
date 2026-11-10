<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class La7StreamTest extends TestCase {

  private const LA7_CINEMA_PAGE = "https://www.la7play.it/dirette/la7-cinema";

  public function test_redirects_la7_to_its_playlist(): void {
    $this->get("/la7/la7/stream.m3u8")
      ->assertRedirect("https://d3k8wzt41aflvx.cloudfront.net/LA7HD/Live.m3u8");
  }

  public function test_redirects_la7_cinema_to_the_hls_playlist_of_the_official_page(): void {
    Http::fake([
      self::LA7_CINEMA_PAGE => Http::response(file_get_contents(base_path("tests/fixtures/la7play-la7-cinema.html"))),
    ]);

    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertRedirect("https://d15umi5iaezxgx.cloudfront.net/LA7D/DRM/HLS/Live.m3u8");
  }

  public function test_follows_a_new_url_on_the_official_page(): void {
    Http::fake([
      self::LA7_CINEMA_PAGE => Http::response('{\"mainLiveUrl\":\"https://cdn.test/new/Live.mpd|https://cdn.test/new/Live.m3u8\"}'),
    ]);

    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertRedirect("https://cdn.test/new/Live.m3u8");
  }

  public function test_answers_502_when_the_page_has_no_playlist(): void {
    Http::fake([
      self::LA7_CINEMA_PAGE => Http::response("<html></html>"),
    ]);

    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertStatus(502);
  }

  public function test_answers_502_when_the_page_fails(): void {
    Http::fake([
      self::LA7_CINEMA_PAGE => Http::response("", 500),
    ]);

    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertStatus(502);
  }

  public function test_answers_502_when_the_page_is_unreachable(): void {
    Http::fake(function () {
      throw new ConnectionException("timeout");
    });

    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertStatus(502);
  }

  public function test_answers_404_for_la7d(): void {
    // La7d became La7 Cinema
    $this->get("/la7/la7d/stream.m3u8")
      ->assertNotFound();
  }
}
