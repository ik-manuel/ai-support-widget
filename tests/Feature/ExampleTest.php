<?php

test('the application redirects guests to the admin login', function () {
    $this->get('/')->assertRedirect();
});
