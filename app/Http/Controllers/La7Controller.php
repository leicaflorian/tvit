<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class La7Controller extends Controller {
    private const LA7_PLAYLIST = "https://d3k8wzt41aflvx.cloudfront.net/LA7HD/Live.m3u8";

    private const LA7_CINEMA_PAGE = "https://www.la7play.it/dirette/la7-cinema";

    public function stream($channel) {
        return match ($channel) {
            "la7"        => redirect(self::LA7_PLAYLIST),
            "la7-cinema" => redirect($this->la7CinemaPlaylist()),
            default      => abort(404),
        };
    }

    /*
     * La7 Cinema (formerly La7d) has only the la7play.it stream: read it from the official page
     * each time, so a new URL is picked up without a release. It is FairPlay-encrypted: it plays
     * where FairPlay is supported (Safari), not in most IPTV players.
     */
    private function la7CinemaPlaylist(): string {
        try {
            $page = Http::withHeaders(["User-Agent" => "Mozilla/5.0"])->timeout(8)->get(self::LA7_CINEMA_PAGE);
        } catch (ConnectionException $e) {
            Log::error("la7play.it unreachable for La7 Cinema: " . $e->getMessage());

            abort(Response::HTTP_BAD_GATEWAY);
        }

        // The player config is escaped JSON: "mainLiveUrl":"<dash>.mpd|<hls>.m3u8"
        if ($page->successful() && preg_match('/mainLiveUrl\\\\?":\\\\?"([^"\\\\]+)/', $page->body(), $match)) {
            foreach (explode("|", $match[1]) as $url) {
                if (str_contains(parse_url($url, PHP_URL_PATH) ?? "", ".m3u8")) {
                    return $url;
                }
            }
        }

        Log::error("La7 Cinema playlist not found on la7play.it: HTTP {$page->status()}");

        abort(Response::HTTP_BAD_GATEWAY);
    }
}
