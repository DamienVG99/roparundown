<?php

namespace App\Livewire\Beheer;

use App\Enums\ItemType;
use App\Models\FixedItem;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Vaste items')]
class VasteItems extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $type = 'fixed';

    public string $duration = '2:00';

    public string $description = '';

    public bool $active = true;

    public function edit(int $id): void
    {
        $item = FixedItem::findOrFail($id);
        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->type = $item->type->value;
        $this->duration = Duration::format($item->default_duration_seconds);
        $this->description = $item->description ?? '';
        $this->active = $item->active;
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'type', 'duration', 'description', 'active');
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(ItemType::class)->only([ItemType::Fixed, ItemType::NewsNos, ItemType::NewsRr])],
            'duration' => ['required'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [], ['name' => 'naam', 'type' => 'soort', 'duration' => 'duur']);

        $seconds = Duration::parse($this->duration);
        if ($seconds === null || $seconds < 5) {
            $this->addError('duration', 'Vul een duur in als mm:ss, bijvoorbeeld 2:30.');

            return;
        }

        FixedItem::updateOrCreate(['id' => $this->editingId], [
            'name' => $this->name,
            'type' => $this->type,
            'default_duration_seconds' => $seconds,
            'description' => $this->description ?: null,
            'active' => $this->active,
        ]);

        $this->cancel();
    }

    public function toggleActive(int $id): void
    {
        $item = FixedItem::findOrFail($id);
        $item->update(['active' => ! $item->active]);
    }

    public function delete(int $id): void
    {
        // Sjabloonregels houden hun eigen titel en duur, dus verwijderen is veilig.
        FixedItem::whereKey($id)->delete();
        if ($this->editingId === $id) {
            $this->cancel();
        }
    }

    public function render()
    {
        return view('livewire.beheer.vaste-items', [
            'items' => FixedItem::query()->withCount('templateSlots')->orderByDesc('active')->orderBy('name')->get(),
            'types' => [ItemType::Fixed, ItemType::NewsNos, ItemType::NewsRr],
        ]);
    }
}
