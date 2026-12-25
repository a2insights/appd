<?php

namespace App\Models;

use App\CarteirinhaStatus;
use AshAllenDesign\ShortURL\Classes\Builder;
use AshAllenDesign\ShortURL\Models\ShortURL;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Carteirinha extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'uuid',
        'associado_id',
        'short_url_id',
        'foto',
        'pdf',
        'status',
        'data_emissao',
        'data_vencimento',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'status' => CarteirinhaStatus::class,
        'data_emissao' => 'date',
        'data_vencimento' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleted(function ($carteirinha) {
            $disk = config('filament.default_filesystem_disk');

            if ($carteirinha->foto) {
                Storage::disk($disk)->delete($carteirinha->foto);
            }
        });

        static::creating(function ($carteirinha) {
            $uuid = Str::uuid();
            $carteirinha->uuid = $uuid;

            $shortURLObject = app(Builder::class)
                ->destinationUrl(route('associados.carteirinhas.validacao', $uuid))
                ->trackIPAddress()
                ->trackVisits()
                ->trackBrowserVersion()
                ->trackOperatingSystem()
                ->trackOperatingSystemVersion()
                ->trackDeviceType()
                ->trackRefererURL()
                ->make();

            $carteirinha->short_url_id = $shortURLObject->id;
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('carteirinhas_fotos')->singleFile();
    }

    protected function fotoUrl(): Attribute
    {
        return Attribute::get(function () {
            $media = $this->getFirstMedia('carteirinhas_fotos');

            if ($media) {
                if ($media->getDiskName() === 's3') {
                    return Cache::remember("carteirinha_foto_url_{$this->id}_{$media->id}", now()->addDays(7), function () use ($media) {
                        return $media->getTemporaryUrl(now()->addDays(7));
                    });
                }

                return $media->getUrl();
            }

            if (! $this->foto) {
                return null;
            }

            $disk = config('filament.default_filesystem_disk');
            $fotoPath = $this->foto;

            if ($disk === 's3') {
                $s3Disk = Storage::disk('s3');
                if ($s3Disk->exists($fotoPath)) {
                    return Cache::remember("carteirinha_foto_url_{$this->id}", now()->addDays(7), function () use ($disk) {
                        $disk = Storage::disk($disk);

                        return $disk->temporaryUrl($this->foto, now()->addDays(7));
                    });
                }
            }

            return Storage::disk($disk)->url($fotoPath);
        })
            ->withoutObjectCaching()
            ->shouldCache();
    }

    public function getQrCodeSvgUrl()
    {
        $disk = config('filesystems.default');

        $qrcodePath = 'carteirinhas/qrcodes/'.$this->uuid.'.svg';

        if ($disk === 's3') {
            $s3Disk = Storage::disk('s3');
            if ($s3Disk->exists($qrcodePath)) {
                return $s3Disk->temporaryUrl($qrcodePath, now()->addMinutes(5));
            }
        }

        return Storage::disk(config('filament.default_filesystem_disk'))->url($qrcodePath);
    }

    public function getQrCodeSvgDataUriImage()
    {
        $svg = $this->getQrCodeSvg();

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function getQrCodeSvg()
    {
        $url = $this->shortUrl->default_short_url;

        return (new Writer(
            new ImageRenderer(
                new RendererStyle(150, 1, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(45, 55, 72))),
                new SvgImageBackEnd
            )
        ))->writeString($url);
    }

    public function associado(): BelongsTo
    {
        return $this->belongsTo(Associado::class);
    }

    public function shortUrl(): BelongsTo
    {
        return $this->belongsTo(ShortURL::class);
    }
}
