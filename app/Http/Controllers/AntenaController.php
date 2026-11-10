<?php

namespace App\Http\Controllers;

use http\Encoding\Stream;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AntenaController extends Controller {
  use \App\Traits\ChannelController;

  private $url = "https://ceres1.visionman.cfd/ah1/usergenx304Jtlrnd.htm";
  private $tsUrl = "https://ceres1.visionman.cfd/ah1/";
  private $referer = "https://ceres1.visionman.cfd/000/anyone.html";


  private function baseUrl(): string {
//    https://github.com/iptv-org/iptv/issues
//    https://iptv-org.github.io/iptv/countries/ro.m3u // lista
    return "https://rundle.deta.dev/hls/LIVE\$#channel/6.m3u8/Level(19012010)?start=LIVE&end=END";

    // comedy play: https://stream1.antenaplay.ro/live/ComedyPlay/playlist.m3u8
    // Antena Monden: https://stream1.antenaplay.ro/live/AntenaMonden/playlist.m3u8
  }

  private function channelName(): string {
    return "antena";
  }

  private const ANTENA_1 = "https://live77cdn2.antenaplay.ro/live2_aws4_sdi01/live2_aws4_sdi01_5000k.m3u8";

  public function stream($channel) {
    if ($channel === "antena1") {
      return $this->antena1Playlist();
    }

    $links = [
      "comedy-play"   => "https://stream1.antenaplay.ro/live/ComedyPlay/playlist.m3u8",
      "antena-monden" => "https://stream1.antenaplay.ro/live/AntenaMonden/playlist.m3u8",
    ];

    if ( !isset($links[$channel])) {
      abort(404);
    }

    return redirect($links[$channel]);
  }

  /*
   * Antena 1's playlist lists its segments on livebalancer02.antenaplay.ro, which answers browser
   * requests (with an Origin header) with a 404 and no CORS headers, while IPTV players get a redirect
   * to the CDN. Serve the playlist with the segments pointing straight to that CDN host, which allows
   * cross-origin requests: only this small text file goes through the server, never the video.
   */
  private function antena1Playlist() {
    try {
      $playlist = Http::timeout(8)->get(self::ANTENA_1);
    } catch (ConnectionException $e) {
      Log::error("Antena 1 playlist unreachable: " . $e->getMessage());

      abort(Response::HTTP_BAD_GATEWAY);
    }

    if ( !$playlist->successful()) {
      Log::error("Antena 1 playlist failed: HTTP {$playlist->status()}");

      abort(Response::HTTP_BAD_GATEWAY);
    }

    $content = str_replace("://livebalancer02.antenaplay.ro/", "://live77cdn2.antenaplay.ro/", $playlist->body());

    return response($content)->withHeaders([
      "Content-Type"  => "application/vnd.apple.mpegurl",
      // a live playlist changes every few seconds
      "Cache-Control" => "no-cache",
    ]);
  }

  public function ts($channel, $url) {
    $response = Http::withHeaders([
      "Referer" => $this->referer,
    ])->get($this->tsUrl . $url);

    return response($response->body());
  }
}
