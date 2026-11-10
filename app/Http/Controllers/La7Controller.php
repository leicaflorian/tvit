<?php

namespace App\Http\Controllers;

class La7Controller extends Controller {
    /*
     * La7's official streams (la7play.it) are DRM-only, so these are third-party restreams published
     * online. La7 Cinema's (formerly La7d) is plain http: IPTV players play it, browsers block it in
     * the https site (Channel::IPTV_ONLY).
     */
    private const PLAYLISTS = [
        "la7"        => "https://d3k8wzt41aflvx.cloudfront.net/LA7HD/Live.m3u8",
        "la7-cinema" => "http://102.129.186.182:81/la7d/index.m3u8",
    ];

    public function stream($channel) {
        abort_unless(isset(self::PLAYLISTS[$channel]), 404);

        return redirect(self::PLAYLISTS[$channel]);
    }
}
