<?php

declare(strict_types=1);

namespace Igniter\Frontend\Models;

use Igniter\Flame\Database\Model;
use Igniter\Main\Helpers\ImageHelper;
use Igniter\System\Models\Concerns\Switchable;
use Igniter\System\Models\Language;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * Banners Model Class
 *
 * @property int $banner_id
 * @property string $name
 * @property string|null $code
 * @property string $type
 * @property string|null $click_url
 * @property int|null $language_id
 * @property string|null $alt_text
 * @property mixed|null $image_code
 * @property string|null $custom_code
 * @property bool $status
 * @property-read mixed $type_label
 * @method static Banner create(array $attributes = [])
 * @mixin Model
 */
#[Fillable(['name', 'code', 'type', 'click_url', 'language_id', 'alt_text', 'image_code', 'custom_code', 'status'])]
#[Table(name: 'igniter_frontend_banners', key: 'banner_id')]
class Banner extends Model
{
    use Switchable;

    /**
     * The type is only offered once the banner exists: new banners start as an image banner, the form's default.
     */
    protected $attributes = [
        'type' => 'image',
    ];

    public $relation = [
        'belongsTo' => [
            'language' => Language::class,
        ],
    ];

    //
    // Accessors & Mutators
    //

    public function getTypeLabelAttribute(): string
    {
        return ucwords($this->type);
    }

    //
    // Helpers
    //

    public function getLanguageIdOptions()
    {
        return $this->dropdown('name');
    }

    public function getImageThumb(array $options = []): array
    {
        $defaults = ['name' => 'no_photo.png', 'path' => 'data/no_photo.png', 'url' => $options['no_photo']];

        if (empty($this->image_code)) {
            return $defaults;
        }

        $image = (array)$this->image_code;

        if (empty($image['path'])) {
            return $defaults;
        }

        return $this->getThumbArray($image['path']);
    }

    public function getCarouselThumbs($options = []): array
    {
        $images = [];

        if (empty($this->image_code)) {
            return $images;
        }

        $image = (array)$this->image_code;

        if (!is_array($image['paths'] ?? null)) {
            return $images;
        }

        foreach ($image['paths'] as $path) {
            $images[] = $this->getThumbArray($path, 120, 120);
        }

        return $images;
    }

    public function getThumbArray(string $file_path, int|array $width = 120, int $height = 120): array
    {
        return [
            'name' => basename($file_path),
            'path' => $file_path,
            'url' => ImageHelper::resize($file_path, $width, $height),
        ];
    }

    protected function casts(): array
    {
        return [
            'image_code' => 'array',
            'language_id' => 'integer',
            'status' => 'boolean',
        ];
    }
}
