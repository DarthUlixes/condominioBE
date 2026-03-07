<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Events\MessageSent;

Route::post('/chat', function (Request $request) {

    logger('ENTRÓ AL CHAT', $request->all());

    broadcast(new MessageSent(
        $request->message,
        $request->department
    ));

    logger('EVENTO EMITIDO');

    return response()->json(['status' => 'Mensaje enviado']);
});


