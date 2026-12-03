<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('ValveDesk')
        ->assertSee('Technical datasheets,')
        ->assertSee('made simple.')
        ->assertSee('Everything needed to prepare reliable valve documentation')
        ->assertSee('How ValveDesk works')
        ->assertSee(route('login'), false);
});
