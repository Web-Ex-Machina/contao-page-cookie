<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;

$GLOBALS['TL_DCA']['tl_article']['palettes']['__selector__'][] = 'cpc_protected';
$GLOBALS['TL_DCA']['tl_article']['subpalettes']['cpc_protected'] = 'cpc_accesses';

PaletteManipulator::create()
    ->addField('cpc_protected', 'protected_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_article')
;

$GLOBALS['TL_DCA']['tl_article']['fields']['cpc_protected'] = [
    'filter' => true,
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_article']['fields']['cpc_accesses'] = [
    'inputType' => 'checkbox',
    'foreignKey' => 'tl_cpc_access.title',
    'eval' => ['mandatory' => true, 'multiple' => true, 'tl_class' => 'clr'],
    'sql' => 'blob NULL',
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];
