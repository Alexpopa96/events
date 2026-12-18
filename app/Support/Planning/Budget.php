<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\Offer;

/** What the event costs so far: accepted offers plus what the client added by hand. */
class Budget
{
    public static function for(ClientEvent $event): array
    {
        $bookings = Bookings::for($event)->map(fn (Offer $offer) => [
            'id' => $offer->id,
            'title' => $offer->providerProfile->company_name,
            'category' => $offer->quoteRequest->category?->name,
            'amount' => $offer->price,
            'paid_amount' => $offer->deposit_paid_at ? (int) $offer->depositAmount() : 0,
            'deposit' => (int) $offer->depositAmount(),
        ]);

        $expenses = $event->expenses()->latest('id')->get()->map(fn ($expense) => [
            'id' => $expense->id,
            'title' => $expense->title,
            'category' => $expense->category,
            'category_label' => ExpenseCategories::LABELS[$expense->category] ?? null,
            'vendor' => $expense->vendor,
            'amount' => $expense->amount,
            'paid_amount' => $expense->paid_amount,
            'due_date' => $expense->due_date?->toDateString(),
            'due_label' => $expense->due_date?->translatedFormat('j M Y'),
            'overdue' => $expense->due_date && $expense->due_date->isPast() && $expense->paid_amount < $expense->amount,
            'notes' => $expense->notes,
        ]);

        return [
            'total' => $event->budget_total,
            'committed' => $bookings->sum('amount') + $expenses->sum('amount'),
            'paid' => $bookings->sum('paid_amount') + $expenses->sum('paid_amount'),
            'bookings' => $bookings->values(),
            'expenses' => $expenses->values(),
            'expenseCategories' => ExpenseCategories::options(),
        ];
    }
}
