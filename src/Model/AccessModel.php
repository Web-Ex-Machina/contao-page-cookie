<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Model;

use Contao\Model;

/**
 * A named access with a duration (in days), opened by one or more triggers.
 *
 * @property int    $id
 * @property string $title
 * @property string $alias
 * @property int    $duration
 */
class AccessModel extends Model
{
    protected static $strTable = 'tl_cpc_access';
}
