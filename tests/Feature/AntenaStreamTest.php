<?php

namespace Tests\Feature;

use Tests\TestCase;

class AntenaStreamTest extends TestCase {

  public function test_redirects_antena_1_to_its_playlist(): void {
    $this->get("/antena/antena1/stream.m3u8")
      ->assertRedirect("https://live77cdn2.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k.m3u8");
  }

  public function test_answers_404_for_an_unknown_channel(): void {
    $this->get("/antena/unknown/stream.m3u8")
      ->assertNotFound();
  }
}
