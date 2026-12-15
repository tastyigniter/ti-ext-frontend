<?php

declare(strict_types=1);

namespace Igniter\Frontend\Tests\Http\Controllers;

use Igniter\Frontend\Models\Banner;

it('loads banners page', function(): void {
    actingAsSuperUser()
        ->get(route('igniter.frontend.banners'))
        ->assertOk();
});

it('loads create banner page', function(): void {
    actingAsSuperUser()
        ->get(route('igniter.frontend.banners', ['slug' => 'create']))
        ->assertOk();
});

it('loads edit banner page', function(): void {
    $banner = Banner::create();

    actingAsSuperUser()
        ->get(route('igniter.frontend.banners', ['slug' => 'edit/'.$banner->getKey()]))
        ->assertOk();
});

it('loads banner preview page', function(): void {
    $banner = Banner::create();

    actingAsSuperUser()
        ->get(route('igniter.frontend.banners', ['slug' => 'preview/'.$banner->getKey()]))
        ->assertOk();
});

it('creates banner', function(): void {
    actingAsSuperUser()
        ->post(route('igniter.frontend.banners', ['slug' => 'create']), [
            'Banner' => [
                'name' => 'Created Banner',
                'code' => 'banner-code',
                'custom_code' => '<h1>Updated Banner</h1>',
                'language_id' => 1,
                'status' => 1,
            ],
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onSave',
        ]);

    expect(Banner::firstWhere('name', 'Created Banner')->type)->toBe('image');
});

it('creates a custom code banner without alt text or a click url', function(): void {
    actingAsSuperUser()
        ->post(route('igniter.frontend.banners', ['slug' => 'create']), [
            'Banner' => [
                'name' => 'Custom Banner',
                'code' => 'custom-banner',
                'type' => 'custom',
                'custom_code' => '<h1>Custom Banner</h1>',
                'click_url' => '',
                'alt_text' => '',
                'language_id' => 1,
                'status' => 1,
            ],
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onSave',
        ]);

    expect(Banner::where('name', 'Custom Banner')->exists())->toBeTrue();
});

it('requires alt text and a click url for an image banner', function(): void {
    actingAsSuperUser()
        ->post(route('igniter.frontend.banners', ['slug' => 'create']), [
            'Banner' => [
                'name' => 'Image Banner',
                'code' => 'image-banner',
                'type' => 'image',
                'click_url' => '',
                'alt_text' => '',
                'language_id' => 1,
                'status' => 1,
            ],
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onSave',
        ])
        ->assertJsonPath('X_IGNITER_ERROR_FIELDS.click_url.0', fn($message): bool => str_contains($message, 'required'))
        ->assertJsonPath('X_IGNITER_ERROR_FIELDS.alt_text.0', fn($message): bool => str_contains($message, 'required'));

    expect(Banner::where('name', 'Image Banner')->exists())->toBeFalse();
});

it('updates banner', function(): void {
    $banner = Banner::create();

    actingAsSuperUser()
        ->post(route('igniter.frontend.banners', ['slug' => 'edit/'.$banner->getKey()]), [
            'Banner' => [
                'name' => 'Updated Banner',
                'code' => 'banner-code',
                'custom_code' => '<h1>Updated Banner</h1>',
                'language_id' => 1,
                'status' => 1,
            ],
        ], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onSave',
        ]);

    expect(Banner::where('name', 'Updated Banner')->exists())->toBeTrue();
});

it('deletes banner', function(): void {
    $banner = Banner::create();

    actingAsSuperUser()
        ->post(route('igniter.frontend.banners', ['slug' => 'edit/'.$banner->getKey()]), [], [
            'X-Requested-With' => 'XMLHttpRequest',
            'X-IGNITER-REQUEST-HANDLER' => 'onDelete',
        ]);

    expect(Banner::find($banner->getKey()))->toBeNull();
});
