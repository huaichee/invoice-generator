<?php

test('the home page redirects to the invoices', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('invoices.index'));
});
