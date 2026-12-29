<?php

declare(strict_types=1);

use ContaoPageCookieBundle\Model\AccessModel;
use ContaoPageCookieBundle\Model\TokenModel;
use ContaoPageCookieBundle\Model\TriggerModel;

$GLOBALS['BE_MOD']['content']['cpc_access'] = [
    'tables' => ['tl_cpc_access'],
];

$GLOBALS['BE_MOD']['content']['cpc_trigger'] = [
    'tables' => ['tl_cpc_trigger', 'tl_cpc_token'],
];

$GLOBALS['TL_MODELS']['tl_cpc_access'] = AccessModel::class;
$GLOBALS['TL_MODELS']['tl_cpc_trigger'] = TriggerModel::class;
$GLOBALS['TL_MODELS']['tl_cpc_token'] = TokenModel::class;
