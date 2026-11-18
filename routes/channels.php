<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Iedereen van de studio mag de rundown live volgen; verslaggevers niet.
Broadcast::channel('rundown', fn (User $user) => $user->role !== Role::Verslaggever);

// Inbox en inbellers: alleen regie en eindredactie.
Broadcast::channel('inbox', fn (User $user) => $user->hasRole(Role::Regie, Role::Eindredactie));
