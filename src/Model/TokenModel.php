<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Model;

use Contao\Model;

/**
 * Single e-mail link issued by an "email_link" trigger. Only the hash of the
 * token is stored.
 *
 * @property int    $id
 * @property int    $pid
 * @property string $token
 * @property int    $createdAt
 * @property int    $expiresAt
 * @property int    $usedAt
 * @property string $returnUrl
 */
class TokenModel extends Model
{
    protected static $strTable = 'tl_cpc_token';

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findValidByToken(string $token): self|null
    {
        $t = static::$strTable;

        return static::findOneBy(["$t.token=?", "$t.expiresAt>?"], [self::hash($token), time()]);
    }
}
