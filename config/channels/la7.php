<?php

use App\Enums\ChannelGroup;

return [
    [
        "id"         => "la7",
        "code"       => "LA7",
        "name"       => "La7",
        "tvgLogo"    => "",
        "tvgName"    => "",
        "tvgId"      => "",
        "groupTitle" => ChannelGroup::LA_7,
        "dvbNum"     => 7
    ],
    [
        // Formerly La7d
        "id"         => "la7-cinema",
        "code"       => "LA7D",
        "name"       => "La7 Cinema",
        "tvgLogo"    => "254",
        "tvgName"    => "",
        "tvgId"      => "",
        "groupTitle" => ChannelGroup::LA_7,
        "dvbNum"     => 29
    ],
];
