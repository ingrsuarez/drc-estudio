<?php

namespace App\Services;

use App\Models\BankReconciliation;
use App\Models\Client;
use App\Models\FactBankMovement;
use App\Models\FactCollection;
use App\Models\FactPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BankReconciliationService
{
    public const SUGGESTION_DAYS = 5;

    public function month(?string $month): string
    {
        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            try {
                $parsed = Carbon::createFromFormat('Y-m', $month, 'America/Argentina/Buenos_Aires');

                if ($parsed !== false && $parsed->format('Y-m') === $month) {
                    return $month;
                }
            } catch (\Throwable) {
                // El mes inválido cae al mes actual.
            }
        }

        return Carbon::now('America/Argentina/Buenos_Aires')->format('Y-m');
    }

    /**
     * @return array{
     *     month: string,
     *     movements: Collection<int, array<string, mixed>>,
     *     unmatchedCollections: Collection<int, FactCollection>,
     *     unmatchedPayments: Collection<int, FactPayment>
     * }
     */
    public function screen(Client $client, string $month): array
    {
        [$from, $to] = $this->bounds($month);

        $links = BankReconciliation::query()
            ->where('client_id', $client->id)
            ->get();

        $linkedMovementIds = $links->pluck('fact_bank_movement_id')->all();
        $linkedCollectionIds = $links->where('match_type', BankReconciliation::TYPE_COLLECTION)->pluck('match_id')->all();
        $linkedPaymentIds = $links->where('match_type', BankReconciliation::TYPE_PAYMENT)->pluck('match_id')->all();

        $movements = FactBankMovement::query()
            ->where('client_id', $client->id)
            ->whereDate('moved_on', '>=', $from)
            ->whereDate('moved_on', '<=', $to)
            ->orderBy('moved_on')
            ->orderBy('id')
            ->get();

        $collections = FactCollection::query()
            ->where('client_id', $client->id)
            ->orderBy('collected_on')
            ->orderBy('id')
            ->get();

        $payments = FactPayment::query()
            ->where('client_id', $client->id)
            ->orderBy('paid_on')
            ->orderBy('id')
            ->get();

        $collectionsById = $collections->keyBy('id');
        $paymentsById = $payments->keyBy('id');
        $linksByMovement = $links->keyBy('fact_bank_movement_id');

        $rows = $movements->map(function (FactBankMovement $movement) use (
            $linksByMovement,
            $collections,
            $payments,
            $collectionsById,
            $paymentsById,
            $linkedCollectionIds,
            $linkedPaymentIds,
        ): array {
            $link = $linksByMovement->get($movement->id);
            $side = $this->side($movement);

            $candidates = collect();

            if ($link === null && $side === BankReconciliation::TYPE_COLLECTION) {
                $candidates = $this->candidates(
                    $collections,
                    $linkedCollectionIds,
                    (string) $movement->credit,
                    $movement->moved_on,
                    'collected_on',
                );
            }

            if ($link === null && $side === BankReconciliation::TYPE_PAYMENT) {
                $candidates = $this->candidates(
                    $payments,
                    $linkedPaymentIds,
                    (string) $movement->debit,
                    $movement->moved_on,
                    'paid_on',
                );
            }

            $matchedLabel = null;

            if ($link !== null) {
                $matched = $link->match_type === BankReconciliation::TYPE_COLLECTION
                    ? $collectionsById->get($link->match_id)
                    : $paymentsById->get($link->match_id);

                $matchedLabel = $matched
                    ? (($link->match_type === BankReconciliation::TYPE_COLLECTION ? 'Cobranza' : 'Pago').' '.$matched->id)
                    : 'Conciliado';
            }

            return [
                'movement' => $movement,
                'side' => $side,
                'link' => $link,
                'status' => $this->status($side, $link),
                'matched_label' => $matchedLabel,
                'candidates' => $candidates,
            ];
        });

        $unmatchedCollections = $collections
            ->filter(fn (FactCollection $row) => $this->inMonth($row->collected_on, $from, $to)
                && ! in_array($row->id, $linkedCollectionIds, true))
            ->values();

        $unmatchedPayments = $payments
            ->filter(fn (FactPayment $row) => $this->inMonth($row->paid_on, $from, $to)
                && ! in_array($row->id, $linkedPaymentIds, true))
            ->values();

        return [
            'month' => $month,
            'movements' => $rows,
            'unmatchedCollections' => $unmatchedCollections,
            'unmatchedPayments' => $unmatchedPayments,
        ];
    }

    public function reconcile(Client $client, int $movementId, string $matchType, int $matchId): BankReconciliation
    {
        $movement = FactBankMovement::query()
            ->where('client_id', $client->id)
            ->whereKey($movementId)
            ->first();

        abort_if($movement === null, 404);

        $side = $this->side($movement);

        if ($side === null || $side !== $matchType) {
            throw ValidationException::withMessages([
                'match_type' => 'Ese movimiento no se puede conciliar con ese tipo.',
            ]);
        }

        $fact = $matchType === BankReconciliation::TYPE_COLLECTION
            ? FactCollection::query()->where('client_id', $client->id)->whereKey($matchId)->first()
            : FactPayment::query()->where('client_id', $client->id)->whereKey($matchId)->first();

        abort_if($fact === null, 404);

        $amount = $matchType === BankReconciliation::TYPE_COLLECTION
            ? (string) $movement->credit
            : (string) $movement->debit;

        if (! $this->sameAmount($amount, (string) $fact->amount)) {
            throw ValidationException::withMessages([
                'match_id' => 'El importe del movimiento y el del hecho tienen que coincidir.',
            ]);
        }

        if (BankReconciliation::query()->where('fact_bank_movement_id', $movement->id)->exists()) {
            throw ValidationException::withMessages([
                'fact_bank_movement_id' => 'Ese movimiento ya está conciliado.',
            ]);
        }

        if (BankReconciliation::query()->where('match_type', $matchType)->where('match_id', $matchId)->exists()) {
            throw ValidationException::withMessages([
                'match_id' => 'Esa cobranza o ese pago ya está conciliado.',
            ]);
        }

        return BankReconciliation::query()->create([
            'client_id' => $client->id,
            'fact_bank_movement_id' => $movement->id,
            'match_type' => $matchType,
            'match_id' => $matchId,
        ]);
    }

    public function undo(Client $client, BankReconciliation $reconciliation): void
    {
        abort_unless($reconciliation->client_id === $client->id, 404);

        $reconciliation->delete();
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function bounds(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month, 'America/Argentina/Buenos_Aires')->startOfMonth();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    private function side(FactBankMovement $movement): ?string
    {
        $debit = (float) $movement->debit;
        $credit = (float) $movement->credit;

        if ($credit > 0 && $debit <= 0) {
            return BankReconciliation::TYPE_COLLECTION;
        }

        if ($debit > 0 && $credit <= 0) {
            return BankReconciliation::TYPE_PAYMENT;
        }

        return null;
    }

    private function status(?string $side, ?BankReconciliation $link): string
    {
        if ($link !== null) {
            return 'Conciliado';
        }

        if ($side === null) {
            return 'No se puede conciliar';
        }

        return 'Sin conciliar';
    }

    /**
     * @param  Collection<int, FactCollection|FactPayment>  $facts
     * @param  list<int>  $linkedIds
     * @return Collection<int, FactCollection|FactPayment>
     */
    private function candidates(Collection $facts, array $linkedIds, string $amount, mixed $movedOn, string $dateField): Collection
    {
        $moved = Carbon::parse($movedOn)->startOfDay();

        return $facts
            ->filter(function ($fact) use ($linkedIds, $amount, $moved, $dateField): bool {
                if (in_array($fact->id, $linkedIds, true)) {
                    return false;
                }

                if (! $this->sameAmount($amount, (string) $fact->amount)) {
                    return false;
                }

                $factDate = Carbon::parse($fact->{$dateField})->startOfDay();

                return abs($moved->diffInDays($factDate)) <= self::SUGGESTION_DAYS;
            })
            ->values();
    }

    private function sameAmount(string $left, string $right): bool
    {
        return number_format((float) $left, 2, '.', '') === number_format((float) $right, 2, '.', '');
    }

    private function inMonth(mixed $date, string $from, string $to): bool
    {
        $value = Carbon::parse($date)->toDateString();

        return $value >= $from && $value <= $to;
    }
}
