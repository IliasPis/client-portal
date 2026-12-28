<?php

namespace App\Console\Commands;

use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\ServiceStatus;
use App\Models\Reminder;
use App\Models\Service;
use App\Services\NotificationDispatcher;
use App\Support\EventText;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Warns the team before a service expires. Each threshold is a window and
 * not a single day: when the scheduler did not run yesterday, the notice of
 * yesterday goes out today. The unique key of renewal_notices makes sure
 * that every notice is sent once.
 */
#[Signature('renewals:check')]
#[Description('Remind the team of services that expire soon')]
class CheckRenewals extends Command
{
    public function handle(NotificationDispatcher $notifications): int
    {
        $thresholds = collect(config('portal.renewal_notice_days'))->sort()->values();

        $services = Service::query()
            ->where('status', ServiceStatus::Active)
            ->whereBetween('expiration_date', [today(), today()->addDays($thresholds->last())])
            ->with('client')
            ->orderBy('expiration_date')
            ->get();

        $sent = 0;

        foreach ($services as $service) {
            $daysLeft = (int) today()->diffInDays($service->expiration_date);
            $threshold = $thresholds->first(fn (int $days) => $daysLeft <= $days);

            $sent += (int) DB::transaction(
                fn (): bool => $this->remind($service, $daysLeft, $threshold, $notifications),
            );
        }

        $this->components->info("Sent {$sent} renewal notice(s).");

        return self::SUCCESS;
    }

    private function remind(
        Service $service,
        int $daysLeft,
        int $threshold,
        NotificationDispatcher $notifications,
    ): bool {
        $isNew = DB::table('renewal_notices')->insertOrIgnore([
            'service_id' => $service->id,
            'expiration_date' => $service->expiration_date->toDateString(),
            'days_before' => $threshold,
        ]);

        if (! $isNew) {
            return false;
        }

        $params = [
            'service' => $service->name,
            'client' => $service->client->company_name,
            'days' => $daysLeft,
            'date' => $service->expiration_date->toDateString(),
        ];

        // A reminder is one record for the whole team and is written in the
        // default language. The notifications are read in each own language.
        ['title' => $title, 'body' => $description] = EventText::notification('renewal.upcoming', $params);

        Reminder::create([
            'owner_type' => ReminderOwner::Staff,
            'client_id' => $service->client_id,
            'website_id' => $service->website_id,
            'service_id' => $service->id,
            'title' => $title,
            'description' => $description,
            'remind_at' => today(),
            'priority' => $threshold <= 7 ? Priority::High : Priority::Normal,
        ]);

        $notifications->notifyStaff(
            'renewal.upcoming',
            $params,
            route('admin.services.show', $service, absolute: false),
        );

        return true;
    }
}
