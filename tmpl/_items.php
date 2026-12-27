<?php

/**
 * @package     TheLoom.Module
 * @subpackage  DinkyNews
 *
 * @copyright   Copyright (C) 2026 The Loom / Stefan Schulz. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 * @link        https://www.the-loom.de
 *
 * Shared markup of the "default" (list) and "cards" layouts. The leading underscore
 * keeps this file out of the module's layout chooser; a template can still override it
 * as html/mod_dinkynews/_items.php.
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\Registry\Registry;

/**
 * @var \Joomla\CMS\Application\CMSApplicationInterface $app
 * @var Registry    $params
 * @var \stdClass[] $items
 * @var string      $variant       "list" or "cards", set by the including layout
 * @var string      $headingTag
 * @var string      $readmoreText
 * @var string      $moreUrl
 * @var string      $moreText
 */

if (!$items) {
    return;
}

if ($params->get('load_css', 1) && $app instanceof CMSWebApplicationInterface) {
    $app->getDocument()->getWebAssetManager()->registerAndUseStyle('mod_dinkynews', 'mod_dinkynews/dinkynews.css');
}

$esc      = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$classSfx = trim((string) $params->get('moduleclass_sfx', ''));
$classSfx = $classSfx !== '' ? ' ' . $esc($classSfx) : '';
?>
<div class="dinkynews dinkynews--<?php echo $variant; ?><?php echo $classSfx; ?>">
    <ul class="dinkynews__items">
        <?php foreach ($items as $item) : ?>
            <li class="dinkynews__item<?php echo $item->featured ? ' is-featured' : ''; ?>">
                <?php if ($item->image) : ?>
                    <?php // The title link right below already names the target, so this one stays out of the tab order. ?>
                    <a class="dinkynews__media" href="<?php echo $item->link; ?>" tabindex="-1" aria-hidden="true">
                        <img src="<?php echo $esc($item->image['src']); ?>" alt=""
                            <?php if ($item->image['width'] && $item->image['height']) : ?>
                                width="<?php echo $item->image['width']; ?>" height="<?php echo $item->image['height']; ?>"
                            <?php endif; ?>
                            loading="lazy" decoding="async">
                    </a>
                <?php endif; ?>
                <div class="dinkynews__body">
                    <<?php echo $headingTag; ?> class="dinkynews__title">
                        <a href="<?php echo $item->link; ?>"><?php echo $esc($item->title); ?></a>
                    </<?php echo $headingTag; ?>>
                    <?php if ($item->intro !== '') : ?>
                        <p class="dinkynews__intro"><?php echo $esc($item->intro); ?></p>
                    <?php endif; ?>
                    <?php if ($readmoreText !== '') : ?>
                        <p class="dinkynews__readmore">
                            <a href="<?php echo $item->link; ?>" aria-label="<?php echo $esc($readmoreText . ': ' . $item->title); ?>">
                                <?php echo $esc($readmoreText); ?>
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($moreUrl !== '' && $moreText !== '') : ?>
        <p class="dinkynews__more"><a href="<?php echo $moreUrl; ?>"><?php echo $esc($moreText); ?></a></p>
    <?php endif; ?>
</div>
