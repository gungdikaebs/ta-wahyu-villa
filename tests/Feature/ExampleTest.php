<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200)
        ->assertSee('favicon.svg', false)
        ->assertSee('favicon.ico', false)
        ->assertSee('apple-touch-icon.png', false);

    expect(file_exists(public_path('favicon.svg')))->toBeTrue()
        ->and(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(filesize(public_path('apple-touch-icon.png')))->toBeGreaterThan(0);
});

test('missing pages render the custom 404 view', function () {
    $this->get('/halaman-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman tidak ditemukan')
        ->assertSee(route('home'))
        ->assertSee(route('availability.index'));
});
