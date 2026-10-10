<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 *
 * List layout: one article below the other, for sidebars and narrow columns.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;

$variant = 'list';

require ModuleHelper::getLayoutPath('mod_dinkynews', '_items');
