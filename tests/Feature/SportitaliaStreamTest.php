<?php

namespace Tests\Feature;

use Tests\TestCase;

class SportitaliaStreamTest extends TestCase {

  public function test_redirects_sportitalia_to_its_playlist(): void {
    $this->get("/sportitalia/sportitalia/stream.m3u8")
      ->assertRedirect("https://distribution.sportitalialive.it/sportitalia/sihd_abr2/playlist.m3u8");
  }

  public function test_answers_404_for_an_unknown_channel(): void {
    $this->get("/sportitalia/unknown/stream.m3u8")
      ->assertNotFound();
  }
}
