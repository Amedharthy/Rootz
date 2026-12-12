<?php

namespace App\Support\Demo;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class BatchQrCode
{
    private const SIZE = 512;

    /** In modules. Four is what the QR standard asks for; scanners need it. */
    private const QUIET_ZONE = 4;

    public static function url(string $code): string
    {
        return config('demo.public_url').'/batch/'.$code;
    }

    /** Level Q survives losing a quarter of the code: creases, glare, a thumb. */
    public static function svg(string $code): string
    {
        $renderer = new ImageRenderer(new RendererStyle(self::SIZE, self::QUIET_ZONE), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString(
            self::url($code),
            Encoder::DEFAULT_BYTE_MODE_ENCODING,
            ErrorCorrectionLevel::Q(),
        );
    }
}
