<?php

namespace App\Console\Commands;

use App\Services\WeatherOutlookTracker;
use App\Services\WeatherTracker;
use Exception;
use Illuminate\Console\Command;

/**
 * One command to run by hand: sends the AccuWeather forecast for the tracked dates already
 * inside its 15-day window, otherwise the long-range Open-Meteo outlook.
 */
class SendWeather extends Command
{
    protected $signature = 'weather:send {--preview : Print the message without sending it to Telegram}';

    protected $description = 'Send the wedding weather (AccuWeather, or the Open-Meteo outlook when still too far away) to Telegram';

    public function handle(WeatherTracker $accuWeather, WeatherOutlookTracker $outlook): int
    {
        $notify = ! $this->option('preview');

        try {
            $readings = $accuWeather->sync($notify);
        } catch (Exception $e) {
            // An AccuWeather outage (e.g. an expired key) shouldn't stop the message: fall back to Open-Meteo.
            report($e);
            $this->warn('AccuWeather failed, falling back to Open-Meteo: '.$e->getMessage());
            $readings = collect();
        }
        [$source, $message] = $readings->isNotEmpty()
            ? ['AccuWeather', $accuWeather->message($readings)]
            : ['Open-Meteo', $outlook->message($outlook->sync($notify))];

        $this->line(strip_tags($message));
        $this->newLine();
        $this->info($notify ? "Sent to Telegram ({$source})." : "Preview only ({$source}), nothing sent.");

        return self::SUCCESS;
    }
}
