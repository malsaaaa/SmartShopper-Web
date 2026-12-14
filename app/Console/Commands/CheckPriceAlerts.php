<?php

namespace App\Console\Commands;

use App\Http\Controllers\TelegramBotController;
use App\Models\PriceAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckPriceAlerts extends Command
{
    protected $signature = 'alerts:check';
    protected $description = 'Tell users when a product has reached their target price';

    public function handle(): int
    {
        $sent = 0;

        PriceAlert::with(['user', 'product.prices.retailer'])->chunkById(100, function ($alerts) use (&$sent) {
            foreach ($alerts as $alert) {
                $best = $alert->product?->bestPriceWithRetailer();
                $lowest = (float) ($best['amount'] ?? 0);

                if ($lowest <= 0) {
                    continue; // no usable price right now
                }

                if ($lowest > $alert->target_price) {
                    // Price is back above the target: re-arm so the next drop notifies again
                    if ($alert->notified_at) {
                        $alert->update(['notified_at' => null]);
                    }
                    continue;
                }

                if ($alert->notified_at) {
                    continue; // already told them about this drop
                }

                if ($this->notify($alert, $lowest, $best['retailer']?->name)) {
                    $alert->update(['notified_at' => now()]);
                    $sent++;
                }
            }
        });

        $this->info("Price alerts sent: {$sent}");
        return self::SUCCESS;
    }

    private function notify(PriceAlert $alert, float $lowest, ?string $store): bool
    {
        $user = $alert->user;
        $name = $alert->product->name;
        $where = $store ? " at {$store}" : '';
        $text = "Price alert: {$name} is now RM " . number_format($lowest, 2) . "{$where}, "
              . "at or below your target of RM " . number_format($alert->target_price, 2) . ".\n"
              . route('product.show', $alert->product_id);

        try {
            if ($user->telegram_chat_id) {
                app(TelegramBotController::class)->sendMessage($user->telegram_chat_id, $text);
                return true;
            }

            // Telegram-only accounts have a placeholder email, so only mail real addresses
            if ($user->email && !str_ends_with($user->email, '@smartshopper.local')) {
                Mail::raw($text, fn ($m) => $m->to($user->email)->subject('Price alert: ' . $name));
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning('Price alert delivery failed', ['alert' => $alert->id, 'error' => $e->getMessage()]);
        }

        return false;
    }
}
