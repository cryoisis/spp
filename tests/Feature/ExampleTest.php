<?php

test('halaman utama mengarahkan pengunjung ke login', function () {
    $this->get('/')->assertRedirect(route('login'));
});
