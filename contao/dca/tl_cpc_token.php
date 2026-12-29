<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

// Read only: tokens are created by the "email_link" triggers
$GLOBALS['TL_DCA']['tl_cpc_token'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_cpc_trigger',
        'closed' => true,
        'notEditable' => true,
        'notCopyable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
                'token' => 'unique',
                'expiresAt' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['createdAt DESC'],
            'headerFields' => ['title', 'type', 'tokenLifetime'],
            'panelLayout' => 'filter;limit',
        ],
        'label' => [
            'fields' => ['createdAt', 'expiresAt', 'usedAt'],
            'format' => '%s → %s <span class="label-info">%s</span>',
        ],
    ],
    'palettes' => [
        'default' => 'createdAt,expiresAt,usedAt,returnUrl',
    ],
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'pid' => [
            'foreignKey' => 'tl_cpc_trigger.title',
            'sql' => 'int(10) unsigned NOT NULL default 0',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'tstamp' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'token' => [
            'sql' => "char(64) NOT NULL default ''",
        ],
        'createdAt' => [
            'flag' => DataContainer::SORT_DAY_DESC,
            'eval' => ['rgxp' => 'datim'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'expiresAt' => [
            'eval' => ['rgxp' => 'datim'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'usedAt' => [
            'filter' => true,
            'eval' => ['rgxp' => 'datim'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'returnUrl' => [
            'sql' => 'text NULL',
        ],
    ],
];
