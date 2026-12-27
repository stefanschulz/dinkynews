<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 */

namespace TheLoom\Module\DinkyNews\Site\Helper;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

class DinkyNewsHelper implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    /**
     * The newest published articles of the configured categories, each reduced to what
     * the layouts print: id, title, link, featured, image (array|null) and intro (string).
     *
     * @return \stdClass[]
     */
    public function getArticles(Registry $params, SiteApplication $app): array
    {
        $component = $app->bootComponent('com_content');

        if (!$component instanceof MVCFactoryServiceInterface) {
            return [];
        }

        $model = $component->getMVCFactory()->createModel('Articles', 'Site', ['ignore_request' => true]);

        $model->setState('params', $app->getParams());
        $model->setState('list.start', 0);
        $model->setState('list.limit', max(1, (int) $params->get('count', 4)));
        $model->setState('list.ordering', 'a.publish_up');
        $model->setState('list.direction', 'DESC');
        $model->setState('load_tags', false);

        $model->setState('filter.published', 1);
        $model->setState('filter.condition', 1);
        $model->setState('filter.access', !ComponentHelper::getParams('com_content')->get('show_noauth'));
        $model->setState('filter.language', $app->getLanguageFilter());

        $categories = array_filter(array_map('intval', (array) $params->get('catid', [])));

        if ($categories) {
            if ($params->get('include_subcategories', 1)) {
                $categories = $this->withSubcategories($categories);
            }

            // Only deleted categories were selected. ArticlesModel takes an empty list as
            // "no filter" and would return the articles of the whole site.
            if (!$categories) {
                return [];
            }

            $model->setState('filter.category_id', $categories);
        }

        $showImage   = (bool) $params->get('show_image', 1);
        $showIntro   = (bool) $params->get('show_intro', 0);
        $introLength = (int) $params->get('intro_length', 300);
        $thumbnails  = new ThumbnailHelper((int) $params->get('image_width', 500), (int) $params->get('image_height', 500));

        $items = [];

        foreach ($model->getItems() ?: [] as $article) {
            $item           = new \stdClass();
            $item->id       = (int) $article->id;
            $item->title    = $article->title;
            $item->featured = (bool) $article->featured;
            $item->link     = Route::_(RouteHelper::getArticleRoute($article->id . ':' . $article->alias, $article->catid, $article->language));
            $item->image    = $showImage ? $thumbnails->forArticle($article) : null;
            $item->intro    = $showIntro ? TextHelper::excerpt((string) $article->introtext, $introLength) : '';

            $items[] = $item;
        }

        return $items;
    }

    /**
     * The given categories plus everything below them. ArticlesModel only resolves
     * subcategories itself ("filter.subcategories") for a single category id, not for a list.
     *
     * @param  int[]  $categories
     *
     * @return int[]
     */
    private function withSubcategories(array $categories): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('c.id'))
            ->from($db->quoteName('#__categories', 'c'))
            ->join(
                'INNER',
                $db->quoteName('#__categories', 'p'),
                $db->quoteName('c.lft') . ' BETWEEN ' . $db->quoteName('p.lft') . ' AND ' . $db->quoteName('p.rgt')
            )
            ->where($db->quoteName('c.extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('p.extension') . ' = ' . $db->quote('com_content'))
            ->whereIn($db->quoteName('p.id'), $categories, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }
}
