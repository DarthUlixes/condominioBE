<?php

use App\Events\MessageSent;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {

    event(new MessageSent("Hola desde prueba", "Conserjería"));

    return "Evento disparado";

    Route::get('/prueba-chat', function () {

    broadcast(new MessageSent("Hola desde prueba", "Conserjería"));

    return "Mensaje disparado por el websocket con éxito.";

});

});

