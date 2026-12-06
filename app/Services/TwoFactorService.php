<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use PragmaRX\Google2FA\Google2FA;

/**
 * The second factor of the Web Manager account.
 *
 * The secret is generated on the Web Manager's own first sign-in, never by
 * the Owner: the Owner creates the account, but the credential belongs to
 * the account holder alone. It is stored encrypted by the model's
 * `encrypted` cast and never leaves the enrolment page.
 */
class TwoFactorService
{
    /**
     * The issuer shown in the authenticator app.
     */
    private const ISSUER = 'PT Tenda Roder Indonesia';

    /**
     * How many 30-second steps on either side of the current one still
     * count as valid. One step tolerates a clock that drifts a little.
     */
    private const VERIFICATION_WINDOW = 1;

    /**
     * The width, in pixels, of the rendered QR code.
     */
    private const QR_SIZE = 400;

    /**
     * Generate a new secret for the account and store it encrypted.
     *
     * The secret is assigned directly on the model: it is a credential, so
     * it is never fillable and never travels through a request payload.
     *
     * @return string The plain secret, for the enrolment page only.
     */
    public static function enrol(User $user): string
    {
        $secret = self::engine()->generateSecretKey();

        $user->two_factor_secret = $secret;
        $user->save();

        return $secret;
    }

    /**
     * Check a submitted code against the stored secret.
     *
     * The comparison is timing-safe, and an account that never enrolled has
     * no secret to check against.
     */
    public static function verify(User $user, string $code): bool
    {
        $secret = $user->two_factor_secret;

        if ($secret === null || $code === '') {
            return false;
        }

        return (bool) self::engine()->verifyKey($secret, $code, self::VERIFICATION_WINDOW);
    }

    /**
     * The QR code the Web Manager scans to enrol its authenticator app.
     *
     * The code is rendered here, on the server: the otpauth URI and the
     * secret it carries never reach a third-party QR image service.
     */
    public static function enrolmentQrCode(User $user, string $secret): string
    {
        $uri = self::engine()->getQRCodeUrl(self::ISSUER, $user->email, $secret);

        $writer = new Writer(new ImageRenderer(new RendererStyle(self::QR_SIZE), new SvgImageBackEnd));

        return $writer->writeString($uri);
    }

    /**
     * The TOTP engine.
     */
    private static function engine(): Google2FA
    {
        return new Google2FA;
    }
}
