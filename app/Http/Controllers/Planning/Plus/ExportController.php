<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\EventGuest;
use App\Support\Planning\Invitation;
use App\Support\Planning\Menus;
use App\Support\Planning\PlusEvent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\Response;

/** The guest list to hand to the venue. */
class ExportController extends Controller
{
    private const STATUSES = [EventGuest::PENDING => 'Fără răspuns', EventGuest::YES => 'Vine', EventGuest::NO => 'Nu vine'];

    public function excel(Request $request)
    {
        $event = PlusEvent::require($request->user());
        $tables = $event->tables()->pluck('name', 'id');

        // Guests type the notes themselves; text starting with "=" would be read as a formula.
        $text = fn (?string $value) => str_starts_with((string) $value, '=') ? "'".$value : (string) $value;

        $rows = $event->guests()->orderBy('name')->get()->map(fn (EventGuest $guest) => [
            'Nume' => $text($guest->name),
            'Telefon' => $text($guest->phone),
            'Locuri' => $guest->party_size,
            'Răspuns' => self::STATUSES[$guest->status],
            'Vin' => $guest->attending,
            'Masa' => $text($tables[$guest->event_table_id] ?? ''),
            'Meniu' => $text(Menus::describe($event, $guest)),
            'Observații' => $text($guest->note),
        ]);

        return (new FastExcel($rows))->download('invitati.xlsx');
    }

    public function pdf(Request $request): Response
    {
        $event = PlusEvent::require($request->user());
        $guests = $event->guests()->orderBy('name')->get();

        return Pdf::setOption('isFontSubsettingEnabled', true)->loadView('pdf.event-guests', [
            'title' => Invitation::for($event)['title'],
            'tables' => $event->tables()->orderBy('id')->get(),
            'guests' => $guests,
            'menus' => Menus::totals($event),
            'describe' => fn (EventGuest $guest) => Menus::describe($event, $guest),
            'statuses' => self::STATUSES,
        ])->setPaper('a4')->download('invitati.pdf');
    }
}
