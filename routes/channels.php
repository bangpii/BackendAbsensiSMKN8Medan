<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
*/

// 🔥 USER PRIVATE CHANNEL
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// 🔥 GLOBAL AUTH CHANNEL (LOGIN / LOGOUT REALTIME)
Broadcast::channel('auth-channel', function () {
    return true; // semua boleh listen
});
