<?php

namespace App\Services\System;

use App\Models\SystemError;
use App\Notifications\ErrorAlert;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Throwable;

/** Groups equal errors and emails about each one at most once a day. */
class ErrorMonitor
{
    public function record(Throwable $error): void
    {
        try {
            $place = Str::after($error->getFile(), base_path().'/').':'.$error->getLine();
            $fingerprint = sha1($error::class.$place);
            // A query's own message carries the values, which can be somebody's text.
            $message = $error instanceof QueryException ? (string) $error->getPrevious()?->getMessage() : $error->getMessage();

            $seen = SystemError::firstOrCreate(['fingerprint' => $fingerprint], [
                'type' => Str::limit($error::class, 250, ''),
                'message' => Str::limit($message, 900),
                'place' => Str::limit($place, 250, ''),
                'last_seen_at' => now(),
            ]);

            if (! $seen->wasRecentlyCreated) {
                $seen->increment('times', 1, ['last_seen_at' => now(), 'message' => Str::limit($message, 900)]);
            }

            if (! app()->runningInConsole()) {
                $seen->forceFill(['path' => Str::limit(request()->path(), 250, '')])->save();
            }

            $this->alert($seen);
        } catch (Throwable $e) {
            // Reporting must never cause another report, as when the database is down.
            Log::warning('An error could not be recorded.', ['reason' => $e::class]);
        }
    }

    private function alert(SystemError $error): void
    {
        $email = config('app.alert_email');

        // The conditional update lets only one of several simultaneous requests send it.
        if ($email && SystemError::whereKey($error->id)
            ->where(fn ($query) => $query->whereNull('alerted_at')->orWhere('alerted_at', '<', now()->subDay()))
            ->update(['alerted_at' => now()]) === 1) {
            Notification::route('mail', $email)->notify(new ErrorAlert($error->type, $error->message, $error->place));
        }
    }
}
