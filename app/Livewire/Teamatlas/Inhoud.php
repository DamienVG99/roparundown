<?php

namespace App\Livewire\Teamatlas;

use App\Models\Team;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Beheer van alles wat bij een team hoort: events, opbrengsten, doorkomsten,
 * cheque-uitreiking, verhalen en historie. Elk onderdeel is een "sectie" met een
 * lijst velden; het formulier en de lijst worden daar uit opgebouwd.
 */
#[Layout('components.layouts.app')]
#[Title('Inhoud van het team')]
class Inhoud extends Component
{
    public Team $team;

    public string $section = 'events';

    public ?int $editingId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    public function mount(Team $team): void
    {
        $this->team = $team;
        $this->resetForm();
    }

    /**
     * relation = relatie op Team, title = veld voor in de lijst,
     * fields: naam => [label, soort (text|number|datetime|money|textarea|checkbox), regels].
     */
    public static function sections(): array
    {
        return [
            'events' => [
                'label' => 'Events', 'relation' => 'events', 'title' => 'title',
                'fields' => [
                    'title' => ['Titel', 'text', ['required', 'string', 'max:160']],
                    'starts_at' => ['Datum en tijd', 'datetime', ['required', 'date']],
                    'location' => ['Locatie', 'text', ['nullable', 'string', 'max:160']],
                    'amount_cents' => ['Opbrengst (€)', 'money', ['nullable']],
                    'description' => ['Omschrijving', 'textarea', ['nullable', 'string', 'max:2000']],
                    'is_highlight' => ['Dit is het grootste event van dat jaar (uitgelicht)', 'checkbox', ['boolean']],
                ],
            ],
            'results' => [
                'label' => 'Opbrengsten', 'relation' => 'results', 'title' => 'year',
                'fields' => [
                    'year' => ['Jaar', 'number', ['required', 'integer', 'between:1990,2100']],
                    'amount_cents' => ['Totaal opgehaald (€)', 'money', ['required']],
                    'note' => ['Toelichting', 'text', ['nullable', 'string', 'max:255']],
                ],
            ],
            'passages' => [
                'label' => 'Doorkomsten', 'relation' => 'passages', 'title' => 'checkpoint',
                'fields' => [
                    'checkpoint' => ['Controlepost', 'text', ['required', 'string', 'max:160']],
                    'expected_at' => ['Verwacht om', 'datetime', ['required', 'date']],
                    'actual_at' => ['Gepasseerd om', 'datetime', ['nullable', 'date']],
                    'note' => ['Notitie', 'text', ['nullable', 'string', 'max:255']],
                ],
            ],
            'cheques' => [
                'label' => 'Cheque-uitreiking', 'relation' => 'chequeHandovers', 'title' => 'location',
                'fields' => [
                    'scheduled_at' => ['Gepland om', 'datetime', ['required', 'date']],
                    'location' => ['Locatie', 'text', ['nullable', 'string', 'max:160']],
                    'amount_cents' => ['Bedrag (€)', 'money', ['nullable']],
                    'handed_over_at' => ['Uitgereikt om', 'datetime', ['nullable', 'date']],
                    'note' => ['Notitie', 'text', ['nullable', 'string', 'max:255']],
                ],
            ],
            'stories' => [
                'label' => 'Verhalen', 'relation' => 'stories', 'title' => 'title',
                'fields' => [
                    'member_name' => ['Teamlid', 'text', ['required', 'string', 'max:120']],
                    'title' => ['Titel', 'text', ['required', 'string', 'max:160']],
                    'label' => ['Label (bijv. ervaringsverhaal)', 'text', ['nullable', 'string', 'max:60']],
                    'body' => ['Verhaal', 'textarea', ['required', 'string', 'max:5000']],
                ],
            ],
            'history' => [
                'label' => 'Historie', 'relation' => 'historyEntries', 'title' => 'title',
                'fields' => [
                    'year' => ['Jaar', 'number', ['required', 'integer', 'between:1900,2100']],
                    'title' => ['Titel', 'text', ['required', 'string', 'max:160']],
                    'body' => ['Toelichting', 'textarea', ['nullable', 'string', 'max:2000']],
                ],
            ],
        ];
    }

    public function select(string $section): void
    {
        abort_unless(isset(self::sections()[$section]), 404);
        $this->section = $section;
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $config = self::sections()[$this->section];
        $row = $this->team->{$config['relation']}()->findOrFail($id);

        $this->editingId = $row->id;
        $this->form = [];
        foreach ($config['fields'] as $name => [, $type]) {
            $value = $row->{$name};
            $this->form[$name] = match ($type) {
                'money' => Money::input($value),
                'datetime' => $value?->format('Y-m-d\TH:i') ?? '',
                'checkbox' => (bool) $value,
                default => (string) $value,
            };
        }
    }

    public function save(): void
    {
        $config = self::sections()[$this->section];

        $rules = [];
        $names = [];
        foreach ($config['fields'] as $name => [$label, , $fieldRules]) {
            $rules["form.$name"] = $fieldRules;
            $names["form.$name"] = mb_strtolower($label);
        }
        $this->validate($rules, [], $names);

        $data = [];
        foreach ($config['fields'] as $name => [$label, $type]) {
            $value = $this->form[$name] ?? null;
            if ($type === 'money') {
                $cents = Money::parse((string) $value);
                if ($value !== '' && $value !== null && $cents === null) {
                    $this->addError("form.$name", 'Vul een bedrag in, bijvoorbeeld 1250 of 1.250,50.');

                    return;
                }
                $value = $cents;
            }
            $data[$name] = ($value === '' ? null : $value);
        }
        if (isset($config['fields']['is_highlight'])) {
            $data['is_highlight'] = (bool) ($data['is_highlight'] ?? false);
        }

        // Opbrengsten: één regel per jaar.
        if ($this->section === 'results') {
            $exists = $this->team->results()->where('year', $data['year'])->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))->exists();
            if ($exists) {
                $this->addError('form.year', 'Dit jaar staat er al. Bewerk de bestaande regel.');

                return;
            }
        }

        $relation = $this->team->{$config['relation']}();
        $row = $this->editingId ? $relation->findOrFail($this->editingId) : $relation->make();
        $row->fill($data)->save();

        // Per jaar maar één uitgelicht event.
        if ($this->section === 'events' && $row->is_highlight) {
            $this->team->events()->whereKeyNot($row->id)->whereYear('starts_at', $row->starts_at->year)->update(['is_highlight' => false]);
        }

        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $config = self::sections()[$this->section];
        $this->team->{$config['relation']}()->whereKey($id)->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = [];
        foreach (self::sections()[$this->section]['fields'] as $name => [, $type]) {
            $this->form[$name] = $type === 'checkbox' ? false : '';
        }
        $this->resetValidation();
    }

    public function render()
    {
        $config = self::sections()[$this->section];

        return view('livewire.teamatlas.inhoud', [
            'sections' => self::sections(),
            'config' => $config,
            'rows' => $this->team->{$config['relation']}()->get(),
        ]);
    }
}
