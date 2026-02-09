<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\User;
use App\Notifications\SubscriptionNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

class CheckSubscriptionRenewals extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:check-renewals';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check subscription renewals and send warning notifications';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking subscription renewals...');

        // Get active subscriptions
        $activeSubscriptions = Subscription::where('status', 'active')
            ->whereNotNull('next_billing_date')
            ->where('next_billing_date', '>', now())
            ->with(['company', 'plan'])
            ->get();

        $notificationsSent = 0;

        foreach ($activeSubscriptions as $subscription) {
            $daysUntilRenewal = now()->diffInDays($subscription->next_billing_date, false);

            // Send notification 7 days before renewal
            if ($daysUntilRenewal === 7) {
                $this->sendRenewalWarning($subscription, 7);
                $notificationsSent++;
            }

            // Send notification 3 days before renewal
            if ($daysUntilRenewal === 3) {
                $this->sendRenewalWarning($subscription, 3);
                $notificationsSent++;
            }

            // Send notification 1 day before renewal
            if ($daysUntilRenewal === 1) {
                $this->sendRenewalWarning($subscription, 1);
                $notificationsSent++;
            }

            // Check if subscription is expiring today
            if ($daysUntilRenewal === 0) {
                $this->sendExpiringTodayNotification($subscription);
                $notificationsSent++;
            }
        }

        // Check for expired subscriptions
        $expiredSubscriptions = Subscription::where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->with(['company', 'plan'])
            ->get();

        foreach ($expiredSubscriptions as $subscription) {
            $this->sendExpiredNotification($subscription);
            $notificationsSent++;
        }

        $this->info("Sent {$notificationsSent} subscription notifications.");

        return 0;
    }

    /**
     * Send renewal warning notification
     */
    protected function sendRenewalWarning(Subscription $subscription, int $days)
    {
        try {
            $companyAdmins = User::where('company_id', $subscription->company_id)
                ->whereHas('roles', function($query) {
                    $query->whereIn('name', ['admin', 'super-admin']);
                })
                ->get();

            if ($companyAdmins->count() > 0) {
                $notification = new SubscriptionNotification(
                    'subscription_renewal_warning',
                    'Subscription Renewal Reminder',
                    "Your subscription to '{$subscription->plan->name}' plan will renew in {$days} day(s). Amount: $" . number_format($subscription->amount, 2) . ". Next billing date: " . $subscription->next_billing_date->format('M d, Y'),
                    $subscription,
                    route('subscriptions.show', $subscription),
                    'mdi:alert',
                    'warning'
                );
                Notification::send($companyAdmins, $notification);
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send renewal warning notification for subscription {$subscription->id}: " . $e->getMessage());
        }
    }

    /**
     * Send expiring today notification
     */
    protected function sendExpiringTodayNotification(Subscription $subscription)
    {
        try {
            $companyAdmins = User::where('company_id', $subscription->company_id)
                ->whereHas('roles', function($query) {
                    $query->whereIn('name', ['admin', 'super-admin']);
                })
                ->get();

            if ($companyAdmins->count() > 0) {
                $notification = new SubscriptionNotification(
                    'subscription_expiring_today',
                    'Subscription Renewing Today',
                    "Your subscription to '{$subscription->plan->name}' plan is renewing today. Amount: $" . number_format($subscription->amount, 2) . " will be charged.",
                    $subscription,
                    route('subscriptions.show', $subscription),
                    'mdi:credit-card',
                    'info'
                );
                Notification::send($companyAdmins, $notification);
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send expiring today notification for subscription {$subscription->id}: " . $e->getMessage());
        }
    }

    /**
     * Send expired notification
     */
    protected function sendExpiredNotification(Subscription $subscription)
    {
        try {
            $companyAdmins = User::where('company_id', $subscription->company_id)
                ->whereHas('roles', function($query) {
                    $query->whereIn('name', ['admin', 'super-admin']);
                })
                ->get();

            if ($companyAdmins->count() > 0) {
                $notification = new SubscriptionNotification(
                    'subscription_expired',
                    'Subscription Expired',
                    "Your subscription to '{$subscription->plan->name}' plan has expired. Please renew to continue using the service.",
                    $subscription,
                    route('subscriptions.index'),
                    'mdi:alert-circle',
                    'danger'
                );
                Notification::send($companyAdmins, $notification);
            }
        } catch (\Exception $e) {
            \Log::error("Failed to send expired notification for subscription {$subscription->id}: " . $e->getMessage());
        }
    }
}

