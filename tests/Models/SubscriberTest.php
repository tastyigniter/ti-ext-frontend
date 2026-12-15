<?php

declare(strict_types=1);

namespace Igniter\Frontend\Tests\Models;

use DrewM\MailChimp\MailChimp;
use Igniter\Frontend\Models\MailchimpSettings;
use Igniter\Frontend\Models\Subscriber;
use Illuminate\Support\Facades\Event;
use Mockery;

it('subscribes an email to the database', function(): void {
    Event::fake();

    $email = 'email@example.com';
    $subscriber = Subscriber::subscribe($email);

    expect($subscriber->email)->toBe($email);
    Event::assertDispatched('igniter.frontend.subscribed');
});

it('subscribes to Mailchimp when listId is provided and configured', function(): void {
    Event::fake();
    MailchimpSettings::set([
        'api_key' => 'some-api-key',
        'list_id' => 'some-list-id',
    ]);

    $email = 'email@example.com';
    $listId = 'list-id';
    Subscriber::subscribe($email, $listId);

    Event::assertDispatched('igniter.frontend.subscribed');
});

it('subscribes to the Mailchimp list from the settings when no list is given', function(): void {
    MailchimpSettings::set([
        'api_key' => 'some-api-key',
        'list_id' => 'settings-list-id',
    ]);
    $mailchimp = Mockery::mock(MailChimp::class);
    $mailchimp->shouldReceive('post')->once()
        ->with('lists/settings-list-id/members', Mockery::on(fn(array $data): bool => $data['email_address'] === 'email@example.com'))
        ->andReturn(['status' => 'subscribed']);
    app()->instance(MailChimp::class, $mailchimp);

    Subscriber::subscribe('email@example.com');
});

it('configures subscriber model correctly', function(): void {
    $slider = new Subscriber;

    expect($slider->getTable())->toBe('igniter_frontend_subscribers')
        ->and($slider->getKeyName())->toBe('id')
        ->and($slider->getFillable())->toBe(['email']);
});
