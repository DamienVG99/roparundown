<?php

namespace App\Livewire\Beheer;

use App\Enums\ItemType;
use App\Models\FixedItem;
use App\Models\HourTemplate;
use App\Models\HourTemplateSlot;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Uursjablonen')]
class Uursjablonen extends Component
{
    public ?int $templateId = null;

    // Sjabloon zelf
    public string $templateName = '';

    public string $templateDescription = '';

    // Nieuw slot: "flex" of een vast-item-id
    public string $newSlot = 'flex';

    public string $newDuration = '';

    public string $newTitle = '';

    // Bestaand slot dat wordt bewerkt
    public ?int $editingSlotId = null;

    public string $slotTitle = '';

    public string $slotDuration = '';

    public string $slotAnchor = '';

    public function mount(): void
    {
        $this->templateId = HourTemplate::query()->orderByDesc('is_default')->orderBy('name')->value('id');
        $this->loadTemplate();
    }

    public function select(int $id): void
    {
        $this->templateId = $id;
        $this->editingSlotId = null;
        $this->loadTemplate();
    }

    private function loadTemplate(): void
    {
        $template = $this->template();
        $this->templateName = $template?->name ?? '';
        $this->templateDescription = $template?->description ?? '';
    }

    private function template(): ?HourTemplate
    {
        return $this->templateId ? HourTemplate::find($this->templateId) : null;
    }

    public function createTemplate(): void
    {
        $template = HourTemplate::create([
            'name' => 'Nieuw sjabloon',
            'is_default' => ! HourTemplate::where('is_default', true)->exists(),
        ]);
        $this->select($template->id);
    }

    public function duplicate(): void
    {
        $source = $this->template();
        if (! $source) {
            return;
        }

        $copy = DB::transaction(function () use ($source) {
            $copy = HourTemplate::create(['name' => $source->name.' (kopie)', 'description' => $source->description, 'is_default' => false]);
            foreach ($source->slots as $slot) {
                $copy->slots()->create($slot->only(['position', 'type', 'fixed_item_id', 'title', 'duration_seconds', 'anchor_minute']));
            }

            return $copy;
        });
        $this->select($copy->id);
    }

    public function saveTemplate(): void
    {
        $this->validate(['templateName' => ['required', 'string', 'max:120'], 'templateDescription' => ['nullable', 'string', 'max:500']]);
        $this->template()?->update(['name' => $this->templateName, 'description' => $this->templateDescription ?: null]);
    }

    public function makeDefault(): void
    {
        $template = $this->template();
        if (! $template) {
            return;
        }
        DB::transaction(function () use ($template) {
            HourTemplate::query()->update(['is_default' => false]);
            $template->update(['is_default' => true]);
        });
    }

    public function deleteTemplate(): void
    {
        $template = $this->template();
        if (! $template || $template->is_default) {
            return;
        }
        $template->delete();
        $this->mount();
    }

    // ---- Slots ----

    public function addSlot(): void
    {
        $template = $this->template();
        if (! $template) {
            return;
        }

        if ($this->newSlot === 'flex') {
            $type = ItemType::Flex;
            $fixed = null;
            $title = $this->newTitle !== '' ? $this->newTitle : 'Vrij blok';
            $seconds = Duration::parse($this->newDuration !== '' ? $this->newDuration : '10:00');
        } else {
            $fixed = FixedItem::findOrFail((int) $this->newSlot);
            $type = $fixed->type;
            $title = $fixed->name;
            $seconds = $this->newDuration !== '' ? Duration::parse($this->newDuration) : $fixed->default_duration_seconds;
        }

        if ($seconds === null || $seconds < 5) {
            $this->addError('newDuration', 'Vul een duur in als mm:ss, bijvoorbeeld 2:30.');

            return;
        }

        $anchor = match ($type) {
            ItemType::NewsNos => 0,
            ItemType::NewsRr => 30,
            default => null,
        };

        $template->slots()->create([
            'position' => ($template->slots()->max('position') ?? -1) + 1,
            'type' => $type,
            'fixed_item_id' => $fixed?->id,
            'title' => $title,
            'duration_seconds' => $seconds,
            'anchor_minute' => $anchor,
        ]);

        $this->reset('newSlot', 'newDuration', 'newTitle');
        $this->resetValidation();
    }

    public function editSlot(int $id): void
    {
        $slot = HourTemplateSlot::where('hour_template_id', $this->templateId)->findOrFail($id);
        $this->editingSlotId = $slot->id;
        $this->slotTitle = $slot->title ?? '';
        $this->slotDuration = Duration::format($slot->duration_seconds);
        $this->slotAnchor = $slot->anchor_minute === null ? '' : (string) $slot->anchor_minute;
    }

    public function saveSlot(): void
    {
        $slot = HourTemplateSlot::where('hour_template_id', $this->templateId)->findOrFail($this->editingSlotId);

        $this->validate([
            'slotTitle' => ['required', 'string', 'max:120'],
            'slotAnchor' => [$slot->type->isNews() ? 'required' : 'nullable', 'integer', 'between:0,59'],
        ], [], ['slotTitle' => 'titel', 'slotAnchor' => 'minuut']);

        $seconds = Duration::parse($this->slotDuration);
        if ($seconds === null || $seconds < 5) {
            $this->addError('slotDuration', 'Vul een duur in als mm:ss, bijvoorbeeld 2:30.');

            return;
        }

        $slot->update([
            'title' => $this->slotTitle,
            'duration_seconds' => $seconds,
            // Alleen nieuws heeft een ankerminuut.
            'anchor_minute' => $slot->type->isNews() ? (int) $this->slotAnchor : null,
        ]);
        $this->editingSlotId = null;
    }

    public function cancelSlot(): void
    {
        $this->editingSlotId = null;
        $this->resetValidation();
    }

    public function move(int $id, int $direction): void
    {
        $slots = $this->template()?->slots()->get()->values();
        $index = $slots?->search(fn ($s) => $s->id === $id);
        if ($index === null || $index === false) {
            return;
        }
        $swap = $index + $direction;
        if ($swap < 0 || $swap >= $slots->count()) {
            return;
        }

        $order = $slots->pluck('id')->all();
        [$order[$index], $order[$swap]] = [$order[$swap], $order[$index]];
        foreach ($order as $position => $slotId) {
            HourTemplateSlot::whereKey($slotId)->update(['position' => $position]);
        }
    }

    public function deleteSlot(int $id): void
    {
        HourTemplateSlot::where('hour_template_id', $this->templateId)->whereKey($id)->delete();
        foreach ($this->template()?->slots()->get() ?? [] as $position => $slot) {
            $slot->update(['position' => $position]);
        }
    }

    public function render()
    {
        $slots = $this->template()?->slots()->get() ?? collect();
        $total = (int) $slots->sum('duration_seconds');

        // Waarschuwing als de nieuwsmomenten niet kloppen met de rest van het uur.
        $warnings = [];
        if ($slots->isNotEmpty() && $total !== 3600) {
            $warnings[] = 'Het sjabloon duurt '.Duration::format($total).' in plaats van 60:00. Vrije blokken rekken of krimpen mee, maar controleer dit even.';
        }
        $anchorMinutes = $slots->whereNotNull('anchor_minute')->pluck('anchor_minute');
        if ($anchorMinutes->count() !== $anchorMinutes->unique()->count()) {
            $warnings[] = 'Twee nieuwsitems hebben dezelfde ankerminuut.';
        }

        return view('livewire.beheer.uursjablonen', [
            'templates' => HourTemplate::query()->withCount('slots')->orderByDesc('is_default')->orderBy('name')->get(),
            'template' => $this->template(),
            'slots' => $slots,
            'total' => $total,
            'warnings' => $warnings,
            'fixedItems' => FixedItem::where('active', true)->orderBy('name')->get(),
        ]);
    }
}
