<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;


/**
 * @property int         $id
 * @property string      $name
 * @property string      $tvg_slug
 * @property string      $tvg_name
 * @property string      $tvg_code
 * @property string      $iptv_code
 * @property string      $logo_url_color
 * @property string      $logo_url_light
 * @property int         $dtt_num
 * @property string      $group
 * @property-read string $m3u8Link
 * @property-read string $rawGuideLink
 * @property-read bool   $geoBlocked
 *
 * @mixin Builder
 */
class Channel extends Model {
  use HasFactory;
  
  protected $fillable = [
    'name',
    'tvg_slug',
    'tvg_name',
    'tvg_code',
    'iptv_code',
    'logo_url_color',
    'logo_url_light',
    'dtt_num',
    'group',
  ];
  
  /**
   * The accessors to append to the model's array form.
   * Must be in snake_case
   *
   * @var array
   */
  protected $appends = ['m3u8_link', 'raw_guide_link', 'now_on_air', 'next_on_air', 'geo_blocked', 'iptv_only'];
  
  /**
   * Groups whose streams are only reachable from an Italian connection.
   */
  public const GEO_BLOCKED_GROUPS = ['rai'];
  
  /**
   * Channels (by tvg_slug) whose stream is served over plain http: IPTV players play it, but browsers
   * block it in the https site (mixed content). The site marks them and still tries to play them.
   */
  public const IPTV_ONLY = ['la7-cinema', 'protv'];
  
  protected function iptvOnly(): Attribute {
    return Attribute::make(
      get: fn($value) => in_array($this->tvg_slug, self::IPTV_ONLY),
    );
  }
  
  
  protected function m3u8Link(): Attribute {
    return Attribute::make(
      get: fn($value) => config("app.app_url") . "/{$this->group}/{$this->tvg_slug}/stream.m3u8",
    );
  }
  
  protected function geoBlocked(): Attribute {
    return Attribute::make(
      get: fn($value) => in_array($this->group, self::GEO_BLOCKED_GROUPS),
    );
  }
  
  protected function rawGuideLink(): Attribute {
    return Attribute::make(
      get: fn($value) => "https://www.superguidatv.it/programmazione-canale/oggi/guida-programmi-tv-{$this->tvg_slug}/{$this->tvg_code}/",
    );
  }
  
  protected function nowOnAir(): Attribute {
    return Attribute::make(
      get: function () {
        $now = Carbon::now();
        
        return $this->programs()->where("start", "<=", $now)
          ->where("end", ">=", $now)->first();
      }
    );
  }
  
  protected function nextOnAir(): Attribute {
    return Attribute::make(
      get: function ($value) {
        /**
         * @var Program $onAir
         */
        $onAir = $this->nowOnAir;
        if ( !$onAir) {
          return null;
        }
        
        return $this->programs()->where("start", $onAir->end)->first();
      },
    );
  }
  
  
  /**
   * @return HasMany
   */
  public function programs(): HasMany {
    return $this->hasMany(Program::class, 'channel_tvg_slug', 'tvg_slug');
  }
  
  public function channelGroup(): BelongsTo {
    return $this->belongsTo(ChannelGroup::class, "group_id");
  }
}
