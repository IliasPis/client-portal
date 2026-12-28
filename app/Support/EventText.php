<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Number;

/**
 * Turns a stored event ("invoice.issued" and its parameters) into a
 * sentence. Activities and notifications are saved as key and parameters,
 * so a Greek client and an English colleague read the same event in their
 * own language, also when they change the language later.
 */
final class EventText
{
    /** @param  array<string, mixed>  $params */
    public static function activity(string $event, array $params): string
    {
        return self::line("events.{$event}.activity", $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{title: string, body: string|null}
     */
    public static function notification(string $event, array $params): array
    {
        $body = "events.{$event}.body";

        return [
            'title' => self::line("events.{$event}.title", $params),
            'body' => Lang::has($body) ? (self::line($body, $params) ?: null) : null,
        ];
    }

    /** @param  array<string, mixed>  $params */
    private static function line(string $key, array $params): string
    {
        return trans_choice($key, (int) ($params['days'] ?? 1), self::readable($params));
    }

    /**
     * Amounts, dates and statuses are stored raw and formatted only here,
     * in the language of the reader.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private static function readable(array $params): array
    {
        if (isset($params['amount'], $params['currency'])) {
            $params['amount'] = Number::currency((float) $params['amount'], $params['currency'], app()->getLocale());
        }

        if (isset($params['date'])) {
            $params['date'] = Carbon::parse($params['date'])->isoFormat('LL');
        }

        if (isset($params['status'])) {
            $params['status'] = __("statuses.{$params['status']}");
        }

        return $params;
    }
}
