<?php

namespace Tests\Feature;

use Tests\TestCase;

class La7StreamTest extends TestCase {

  public function test_redirects_la7_to_its_playlist(): void {
    $this->get("/la7/la7/stream.m3u8")
      ->assertRedirect("https://d3k8wzt41aflvx.cloudfront.net/LA7HD/Live.m3u8");
  }

  public function test_redirects_la7_cinema_to_the_third_party_restream(): void {
    // The official stream is DRM-only: this is a restream published online, over plain http
    $this->get("/la7/la7-cinema/stream.m3u8")
      ->assertRedirect("http://102.129.186.182:81/la7d/index.m3u8");
  }

  public function test_answers_404_for_la7d(): void {
    // La7d became La7 Cinema
    $this->get("/la7/la7d/stream.m3u8")
      ->assertNotFound();
  }
}
