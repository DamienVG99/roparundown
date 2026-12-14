<?php

namespace App\Http\Controllers;

use App\Livewire\Teamatlas\Events;
use App\Livewire\Teamatlas\Money;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV-export van de eventlijst, met dezelfde filters als het scherm. Puntkomma-gescheiden, zodat Excel NL het goed opent. */
class TeamEventExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $events = Events::query(
            (string) $request->query('year', ''),
            (string) $request->query('route', ''),
            (string) $request->query('q', ''),
            $request->boolean('highlights'),
        )->get();

        return response()->streamDownload(function () use ($events) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM voor Excel
            fputcsv($out, ['Datum', 'Tijd', 'Event', 'Team', 'Route', 'Locatie', 'Opbrengst', 'Uitgelicht'], ';');
            foreach ($events as $e) {
                fputcsv($out, [
                    $e->starts_at->format('d-m-Y'), $e->starts_at->format('H:i'), $e->title, $e->team->name,
                    $e->team->route?->name, $e->location, $e->amount_cents === null ? '' : Money::input($e->amount_cents),
                    $e->is_highlight ? 'ja' : '',
                ], ';');
            }
            fclose($out);
        }, 'events-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
