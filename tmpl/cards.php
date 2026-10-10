<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 *
 * Cards layout: articles side by side, as a grid or as the track of a template slider.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;

$variant = 'cards';

require ModuleHelper::getLayoutPath('mod_dinkynews', '_items');
