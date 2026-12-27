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
use Joomla\CMS\Language\Multilanguage;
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
        $data['moreUrl']      = $this->menuItemUrl((int) $params->get('more_link', 0));
        $data['moreText']     = trim((string) $params->get('more_text', ''));
        $data['readmoreText'] = trim((string) $params->get('readmore_text', ''));
        $data['headingTag']   = 'h' . min(5, max(2, (int) $params->get('heading_level', 3)));

        return $data;
    }

    /**
     * Ready-to-print address of a menu item, empty if it leads nowhere: deleted, unpublished,
     * a separator or a heading.
     */
    private function menuItemUrl(int $id): string
    {
        $menu = $this->getApplication()->getMenu();
        $item = $menu->getItem($id);

        // An alias may point to another alias; the limit stops one that points to itself.
        for ($i = 0; $i < 5 && $item?->type === 'alias'; $i++) {
            $item = $menu->getItem((int) $item->getParams()->get('aliasoptions'));
        }

        // Without its language, an item of another language gets the prefix of the current one: 404.
        $language = (string) $item?->language;
        $lang     = Multilanguage::isEnabled() && !\in_array($language, ['', '*'], true) ? '&lang=' . $language : '';

        return match ($item?->type) {
            'component' => Route::_('index.php?Itemid=' . $item->id . $lang),
            'url'       => str_starts_with($item->link, 'index.php')
                ? Route::_($item->link)
                : htmlspecialchars($item->link, ENT_QUOTES, 'UTF-8'),
            default     => '',
        };
    }
}
