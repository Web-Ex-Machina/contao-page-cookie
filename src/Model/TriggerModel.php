<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle\Model;

use Contao\Model;
use Contao\Model\Collection;
use Contao\StringUtil;

/**
 * @property int        $id
 * @property string     $title
 * @property string     $alias
 * @property string     $type
 * @property string|null $accesses
 * @property int        $form
 * @property bool       $hideForm
 * @property int        $tokenLifetime
 * @property int        $jumpTo
 * @property bool       $published
 */
class TriggerModel extends Model
{
    public const TYPE_LINK = 'link';

    public const TYPE_FORM = 'form';

    public const TYPE_EMAIL_LINK = 'email_link';

    protected static $strTable = 'tl_cpc_trigger';

    /**
     * @return list<int>
     */
    public function getAccessIds(): array
    {
        return array_values(array_map(\intval(...), StringUtil::deserialize($this->accesses, true)));
    }

    public static function findPublishedLinkByAlias(string $alias): self|null
    {
        $t = static::$strTable;

        return static::findOneBy(["$t.alias=?", "$t.type=?", "$t.published=1"], [$alias, self::TYPE_LINK]);
    }

    /**
     * @return Collection<self>|null
     */
    public static function findPublishedByForm(int $formId): Collection|null
    {
        $t = static::$strTable;

        return static::findBy(
            ["$t.form=?", "$t.type IN ('".self::TYPE_FORM."', '".self::TYPE_EMAIL_LINK."')", "$t.published=1"],
            [$formId],
            ['order' => "$t.id"],
        );
    }
}
