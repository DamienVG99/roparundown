<?php

namespace Database\Seeders;

use App\Enums\ItemType;
use App\Enums\Role;
use App\Models\FixedItem;
use App\Models\HourTemplate;
use App\Models\RundownHour;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Demo-gegevens om lokaal mee te werken. Wachtwoord van alle studio-accounts: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $people = [
            ['Damiën', 'eindredactie@roparun.test', Role::Eindredactie, null],
            ['Sanne', 'regie@roparun.test', Role::Regie, null],
            ['Redactie', 'redactie@roparun.test', Role::Redactie, null],
            ['Bas', 'dj@roparun.test', Role::Dj, null],
            ['Eva', 'nieuws@roparun.test', Role::Nieuwslezer, null],
            ['Joost', 'joost@roparun.test', Role::Verslaggever, 'auto 1'],
            ['Mark', 'mark@roparun.test', Role::Verslaggever, 'motor 2'],
            ['Lotte', 'lotte@roparun.test', Role::Verslaggever, 'auto 3'],
        ];

        foreach ($people as [$name, $email, $role, $team]) {
            // Bewust geen factory: die werkt niet in productie (zonder dev-pakketten).
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'team' => $team,
                'password' => $role === Role::Verslaggever ? null : 'password',
            ]);

            if ($role === Role::Verslaggever) {
                $this->command?->info("Inloglink {$name}: ".url('/l/'.$user->issueLoginToken()));
            }
        }

        $nos = FixedItem::create(['name' => 'NOS Nieuws', 'type' => ItemType::NewsNos, 'default_duration_seconds' => 300, 'description' => 'Opgenomen, start door de studio']);
        $rr = FixedItem::create(['name' => 'Roparun Radio Nieuws', 'type' => ItemType::NewsRr, 'default_duration_seconds' => 180, 'description' => 'Live met nieuwslezer']);
        $stand = FixedItem::create(['name' => 'Tussenstand route', 'type' => ItemType::Fixed, 'default_duration_seconds' => 120]);
        $jingle = FixedItem::create(['name' => 'Jingle en muziek', 'type' => ItemType::Fixed, 'default_duration_seconds' => 480]);
        $traffic = FixedItem::create(['name' => 'Verkeer en route-update', 'type' => ItemType::Fixed, 'default_duration_seconds' => 120]);

        $template = HourTemplate::create(['name' => 'Standaard uur', 'is_default' => true]);
        $slots = [
            [ItemType::NewsNos, $nos, 300, 0],
            [ItemType::Fixed, $stand, 120, null],
            [ItemType::Flex, null, 600, null],
            [ItemType::Fixed, $jingle, 480, null],
            [ItemType::Fixed, $traffic, 120, null],
            [ItemType::Flex, null, 180, null],
            [ItemType::NewsRr, $rr, 180, 30],
            [ItemType::Flex, null, 900, null],
            [ItemType::Fixed, $jingle, 480, null],
            [ItemType::Flex, null, 240, null],
        ];
        foreach ($slots as $position => [$type, $fixed, $seconds, $anchorMinute]) {
            $template->slots()->create([
                'position' => $position,
                'type' => $type,
                'fixed_item_id' => $fixed?->id,
                'title' => $fixed?->name ?? 'Vrij blok',
                'duration_seconds' => $seconds,
                'anchor_minute' => $anchorMinute,
            ]);
        }

        // Een paar uur rundown rond nu, zodat alle schermen iets te tonen hebben.
        $start = CarbonImmutable::now()->startOfHour()->subHour();
        for ($h = 0; $h < 5; $h++) {
            $hourStart = $start->addHours($h);
            $hour = RundownHour::create(['starts_at' => $hourStart, 'hour_template_id' => $template->id]);

            foreach ($template->slots as $slot) {
                $hour->items()->create([
                    'position' => $slot->position,
                    'type' => $slot->type,
                    'title' => $slot->title,
                    'planned_duration_seconds' => $slot->duration_seconds,
                    'fixed_item_id' => $slot->fixed_item_id,
                    'anchor_at' => $slot->anchor_minute === null ? null : $hourStart->addMinutes($slot->anchor_minute),
                    'anchor_window_seconds' => $slot->anchor_minute === null ? null : 180,
                ]);
            }
        }
    }
}
