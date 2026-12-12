<?php

namespace App\Services;

use App\Models\CashFlowEntry;
use App\Models\Client;
use App\Models\FactBankMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class CashFlowForecast
{
    /**
     * @return array{opening: float, shortfall: bool, weeks: list<array{week_start: string, expected_in: float, expected_out: float, balance: float}>}
     */
    public function present(Client $client): array
    {
        $monday = $this->currentMonday();
        $opening = $this->opening($client, $monday);
        $entries = CashFlowEntry::query()
            ->where('client_id', $client->id)
            ->whereDate('week_start', '>=', $monday->toDateString())
            ->get()
            ->keyBy(fn (CashFlowEntry $entry) => $entry->week_start->toDateString());

        $balance = $opening;
        $weeks = [];
        $shortfall = false;

        for ($week = 0; $week < 13; $week++) {
            $start = $monday->copy()->addWeeks($week)->toDateString();
            $entry = $entries->get($start);
            $expectedIn = (float) ($entry->expected_in ?? 0);
            $expectedOut = (float) ($entry->expected_out ?? 0);
            $balance += $expectedIn - $expectedOut;

            if ($balance < 0) {
                $shortfall = true;
            }

            $weeks[] = [
                'week_start' => $start,
                'expected_in' => $expectedIn,
                'expected_out' => $expectedOut,
                'balance' => $balance,
            ];
        }

        return [
            'opening' => $opening,
            'shortfall' => $shortfall,
            'weeks' => $weeks,
        ];
    }

    public function currentMonday(): CarbonInterface
    {
        return Carbon::now('America/Argentina/Buenos_Aires')->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    private function opening(Client $client, CarbonInterface $monday): float
    {
        $credit = (float) FactBankMovement::query()
            ->where('client_id', $client->id)
            ->whereDate('moved_on', '<', $monday->toDateString())
            ->sum('credit');
        $debit = (float) FactBankMovement::query()
            ->where('client_id', $client->id)
            ->whereDate('moved_on', '<', $monday->toDateString())
            ->sum('debit');

        return $credit - $debit;
    }
}
