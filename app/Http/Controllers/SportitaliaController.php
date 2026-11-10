<?php

namespace App\Http\Controllers;

class SportitaliaController extends Controller {
  // Playlists by tvg_slug, as used by the official player (sportitalialive.it/sihd/).
  // The distribution host redirects to one of its streamup.eu servers.
  private const PLAYLISTS = [
    "sportitalia"            => "https://distribution.sportitalialive.it/sportitalia/sihd_abr2/playlist.m3u8",
    // official player: sportitalialive.it/sisolocalcio/
    "sportitalia-solocalcio" => "https://distribution.sportitalialive.it/sportitalia/sisolocalcio_abr/playlist.m3u8",
  ];

  public function stream($channel) {
    abort_unless(isset(self::PLAYLISTS[$channel]), 404);

    return redirect(self::PLAYLISTS[$channel]);
  }
}
