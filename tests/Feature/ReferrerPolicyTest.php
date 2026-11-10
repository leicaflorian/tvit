<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferrerPolicyTest extends TestCase {
  use RefreshDatabase;

  public function test_pages_send_no_referrer_to_stream_hosts(): void {
    // Antena's CDN answers 403 to segment requests from a browser that sends another site's Referer
    $this->get("/channels")
      ->assertOk()
      ->assertSee('<meta name="referrer" content="no-referrer">', false);
  }
}
