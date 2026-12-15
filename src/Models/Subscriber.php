<?php

declare(strict_types=1);

namespace Igniter\Frontend\Models;

use DrewM\MailChimp\MailChimp;
use Igniter\Flame\Database\Model;
use Igniter\Flame\Exception\ApplicationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Facades\Event;

/**
 * Subscriber Model Class
 *
 * @property int $id
 * @property string|null $name
 * @property string $email
 * @property int $statistics
 * @property string|null $created_at
 * @property string|null $updated_at
 * @mixin Model
 */
#[Fillable(['email'])]
#[Table(name: 'igniter_frontend_subscribers', key: 'id')]
class Subscriber extends Model
{
    public static function subscribe(string $email, ?string $listId = null): static
    {
        $data = ['email' => $email];

        /** @var static $subscribe */
        $subscribe = self::firstOrCreate($data);

        // Forms that pass no list (the footer newsletter) use the list from the Mailchimp settings
        $listId = $listId ?: (string)MailchimpSettings::get('list_id');
        if ($listId !== '' && MailchimpSettings::isConfigured()) {
            $subscribe->subscribeToMailchimp($listId);
        }

        Event::dispatch('igniter.frontend.subscribed', [$subscribe, $data]);

        return $subscribe;
    }

    public function subscribeToMailchimp(?string $listId = null, array $options = [])
    {
        throw_unless(MailchimpSettings::isConfigured(), new ApplicationException(
            'MailChimp List ID is missing. Enter your mailchimp api key and list ID from the admin settings page',
        ));

        $listId ??= (string)MailchimpSettings::get('list_id');

        $response = resolve(MailChimp::class)->post(sprintf('lists/%s/members', $listId), array_merge([
            'email_address' => $this->email,
            'status' => 'subscribed',
            'email_type' => 'html',
        ], $options));

        $errorMessage = array_get($response, 'detail', '');

        throw_if(strlen((string)$errorMessage) && array_get($response, 'status') !== 200, new ApplicationException($errorMessage));

        return $response;
    }
}
