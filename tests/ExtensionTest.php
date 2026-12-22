<?php

declare(strict_types=1);

namespace Igniter\Frontend\Tests;

use Igniter\Flame\Translation\Models\Translation;
use Igniter\Frontend\Classes\ReCaptcha;
use Igniter\Frontend\Extension;
use Igniter\Frontend\Models\CaptchaSettings;
use Igniter\Frontend\Models\MailchimpSettings;
use Illuminate\Support\Facades\Validator;

it('creates recaptcha service correctly', function(): void {
    $service = resolve('recaptcha');

    expect($service)->toBeInstanceOf(ReCaptcha::class);
});

it('registers recaptcha validation rule correctly', function(): void {
    $recaptcha = mock(ReCaptcha::class);
    $recaptcha->shouldReceive('verifyResponse')->andReturnTrue()->once();
    app()->instance('recaptcha', $recaptcha);

    $validated = Validator::make(['g-recaptcha-response' => 'token'], [
        'g-recaptcha-response' => 'required|recaptcha',
    ])->passes();

    expect($validated)->toBeTrue();
});

it('shows the recaptcha message in the language of the request', function(): void {
    $recaptcha = mock(ReCaptcha::class);
    $recaptcha->shouldReceive('verifyResponse')->andReturnFalse();
    app()->instance('recaptcha', $recaptcha);

    // The rule is registered once per worker; the message must follow each request's locale.
    Translation::create([
        'locale' => 'fr', 'namespace' => 'igniter.frontend', 'group' => 'default', 'item' => 'captcha.error_recaptcha', 'text' => 'Captcha non valide.',
    ]);
    app()->setLocale('fr');

    $errors = Validator::make(['g-recaptcha-response' => 'token'], ['g-recaptcha-response' => 'recaptcha'])->errors();

    expect($errors->first('g-recaptcha-response'))->toBe('Captcha non valide.');
});

it('gives each request its own recaptcha service, with the current settings', function(): void {
    $first = resolve('recaptcha');

    app()->forgetScopedInstances();

    expect(resolve('recaptcha'))->not->toBe($first);
});

it('registers permissions', function(): void {
    $extension = new Extension(app());

    $permissions = $extension->registerPermissions();

    expect($permissions)->toHaveKeys([
        'Igniter.FrontEnd.ManageSettings',
        'Igniter.FrontEnd.ManageBanners',
        'Igniter.FrontEnd.ManageSlideshow',
    ]);
});

it('registers system settings', function(): void {
    $extension = new Extension(app());

    $settings = $extension->registerSettings();

    expect($settings)->toHaveKey('captchasettings')
        ->and($settings['captchasettings']['model'])->toBe(CaptchaSettings::class)
        ->and($settings['captchasettings']['permissions'])->toBe(['Igniter.FrontEnd.ManageSettings'])
        ->and($settings)->toHaveKey('mailchimpsettings')
        ->and($settings['mailchimpsettings']['model'])->toBe(MailchimpSettings::class)
        ->and($settings['mailchimpsettings']['permissions'])->toBe(['Igniter.FrontEnd.ManageSettings']);
});

it('registers navigation', function(): void {
    $extension = new Extension(app());

    $navigation = $extension->registerNavigation();

    expect($navigation)->toHaveKeys(['design'])
        ->and($navigation['design']['child'])->toHaveKeys(['sliders']);
});

it('registers mail templates', function(): void {
    $extension = new Extension(app());

    $templates = $extension->registerMailTemplates();

    expect($templates)->toHaveKey('igniter.frontend::mail.contact');
});
