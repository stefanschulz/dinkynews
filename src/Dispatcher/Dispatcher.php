<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 */

namespace TheLoom\Module\DinkyNews\Site\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;
use Joomla\CMS\Router\Route;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array|false
    {
        $data = parent::getLayoutData();

        if ($data === false) {
            return false;
        }

        $params = $data['params'];

        $data['items'] = $this->getHelperFactory()
            ->getHelper('DinkyNewsHelper')
            ->getArticles($params, $this->getApplication());

        // Resolved here rather than in the layouts so both of them (and any template
        // override) get the same ready-to-print values.
        $moreItemId           = (int) $params->get('more_link', 0);
        $data['moreUrl']      = $moreItemId ? Route::_('index.php?Itemid=' . $moreItemId) : '';
        $data['moreText']     = trim((string) $params->get('more_text', ''));
        $data['readmoreText'] = trim((string) $params->get('readmore_text', ''));
        $data['headingTag']   = 'h' . min(5, max(2, (int) $params->get('heading_level', 3)));

        return $data;
    }
}
