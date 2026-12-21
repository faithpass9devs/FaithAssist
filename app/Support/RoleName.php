<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Role names are typed by administrators (uppercased, with hyphens or accents),
 * so comparisons against the names the code expects must ignore those differences.
 */
final class RoleName
{
    public const SUPERADMIN = 'Superadmin';

    public const PARISH_COORDINATOR = 'Coordinador de Parroquia';

    public const CHAPEL_COORDINATOR = 'Coordinador de Capilla';

    public const CAPTURIST = 'Capturista';

    public const ATTENDANCE = 'Asistencia';

    public static function normalize(?string $name): string
    {
        $ascii = Str::ascii((string) $name);

        return Str::lower((string) preg_replace('/[^a-z0-9]+/i', '', $ascii));
    }

    public static function matches(?string $actual, string $expected): bool
    {
        $normalized = self::normalize($actual);

        return $normalized !== '' && $normalized === self::normalize($expected);
    }
}
