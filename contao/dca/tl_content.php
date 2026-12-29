<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;

$GLOBALS['TL_DCA']['tl_content']['palettes']['__selector__'][] = 'cpc_protected';
$GLOBALS['TL_DCA']['tl_content']['subpalettes']['cpc_protected'] = 'cpc_accesses';

$manipulator = PaletteManipulator::create()
    ->addField('cpc_protected', 'protected_legend', PaletteManipulator::POSITION_APPEND)
;

foreach ($GLOBALS['TL_DCA']['tl_content']['palettes'] as $name => $palette) {
    if (\is_string($palette) && str_contains($palette, '{protected_legend')) {
        $manipulator->applyToPalette($name, 'tl_content');
    }
}

$GLOBALS['TL_DCA']['tl_content']['fields']['cpc_protected'] = [
    'filter' => true,
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true],
    'sql' => "char(1) NOT NULL default ''",
];

$GLOBALS['TL_DCA']['tl_content']['fields']['cpc_accesses'] = [
    'inputType' => 'checkbox',
    'foreignKey' => 'tl_cpc_access.title',
    'eval' => ['mandatory' => true, 'multiple' => true, 'tl_class' => 'clr'],
    'sql' => 'blob NULL',
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];
