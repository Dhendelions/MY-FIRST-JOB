<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Testing\Fakes\EventFake;

class RealtimeBroadcaster
{
    /**
     * Keep a user mutation independent from Reverb availability.  A broadcast
     * is advisory to other browsers; the committed database transaction is not.
     * In HTTP requests it is therefore sent only after the Livewire response has
     * been returned. Event fakes stay synchronous so broadcast contracts remain
     * directly testable.
     */
    public static function afterResponse(object $event): void
    {
        if (Event::getFacadeRoot() instanceof EventFake) {
            self::toOthers($event);
            return;
        }

        app()->terminating(static function () use ($event): void {
            self::toOthers($event);
        });
    }

    public static function toOthers(object $event): void
    {
        if (Event::getFacadeRoot() instanceof EventFake) {
            broadcast($event)->toOthers();
            return;
        }

        if (config('broadcasting.default') === 'reverb') {
            $host = (string) config('broadcasting.connections.reverb.options.host', '127.0.0.1');
            $port = (int) config('broadcasting.connections.reverb.options.port', 8080);

            if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)) {
                $cacheKey = "reverb_loopback_up:{$port}";
                $cached = Cache::get($cacheKey);
                if ($cached === false) {
                    return;
                }
                if ($cached === null) {
                    $errno = 0;
                    $errstr = '';
                    $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.03);
                    if (!$fp) {
                        Cache::put($cacheKey, false, now()->addSeconds(10));
                        return;
                    }
                    fclose($fp);
                    Cache::put($cacheKey, true, now()->addSeconds(3));
                }
            }
        }

        rescue(static function () use ($event): void {
            broadcast($event)->toOthers();
        }, report: false);
    }
}
