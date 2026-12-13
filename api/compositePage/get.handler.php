<?php

use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePageBlock as CompositePageBlock;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

// ============================================================
// 1. ПОЛУЧЕНИЕ ДАННЫХ ОТДЕЛЬНОГО БЛОКА
// GET /handler/compositePage/{pageID}/block/{blockID}?locale=ru_RU
// ============================================================
if ($CMSCore->urlp->getPath(3) === 'block') {
  $blockID = (int) $CMSCore->urlp->getPath(4);

  if (!$blockID || !CompositePageBlock::existsByID($CMSCore, $blockID)) {
    $handlerMessage = 'API ERROR: Block not found.';
    $handlerStatusCode = 0;
    return;
  }

  $block = new CompositePageBlock($CMSCore, $blockID);
  $block->initData(['texts', 'type', 'tpl', 'sortOrder']);

  $localeName = $_GET['locale'] ?? $CMSCore->locale->getName();

  $handlerOutputData['block'] = [
    'id' => $block->getID(),
    'type' => $block->getType(),
    'tpl' => $block->hasCustomTPL() ? $block->getTPL() : '',
    'sortOrder' => $block->getSortOrder(),
    'title' => $block->getTitle($localeName),
    'content' => $block->getContent($localeName)
  ];

  $handlerMessage = $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
  $handlerStatusCode = 1;
  return;
}

// ============================================================
// 2. ПОЛУЧЕНИЕ ДАННЫХ ВСЕЙ СТРАНИЦЫ
// GET /handler/compositePage/{pageID}
// ============================================================
$pageID = (int) $CMSCore->urlp->getPath(2);

if (!$pageID || !CompositePage::existsByID($CMSCore, $pageID)) {
  $handlerMessage = 'API ERROR: Page not found.';
  $handlerStatusCode = 0;
  return;
}

$compositePage = new CompositePage($CMSCore, $pageID);
$compositePage->initData(['*']);

$localeName = $_GET['locale'] ?? $CMSCore->locale->getName();

// Получаем список доступных TPL-шаблонов из папки compositePage/blocks
$themeBaseName = $CMSCore->configurator->existsDatabaseEntryValue('base_template')
  ? $CMSCore->configurator->getDatabaseEntryValue('base_template')
  : 'default';

$availableTpls = [];

// Сначала ищем в теме сайта
$directory = CMS_ROOT_DIRECTORY . '/themes/base/' . $themeBaseName . '/templates/page/compositePage/blocks';
if (is_dir($directory)) {
  foreach (glob($directory . '/*.tpl') as $file) {
    $availableTpls[] = basename($file);
  }
}

// Если не нашли — ищем в теме админки
if (empty($availableTpls)) {
  $directory = CMS_ROOT_DIRECTORY . '/themes/admin/' . $themeBaseName . '/templates/page/compositePage/blocks';
  if (is_dir($directory)) {
    foreach (glob($directory . '/*.tpl') as $file) {
      $availableTpls[] = basename($file);
    }
  }
}

sort($availableTpls);

$blocksData = [];
$blocks = $compositePage->getBlocks();

foreach ($blocks as $block) {
  $block->initData(['*']);
  $blocksData[] = [
    'id' => $block->getID(),
    'type' => $block->getType(),
    'tpl' => $block->hasCustomTPL() ? $block->getTPL() : '',
    'sortOrder' => $block->getSortOrder(),
    'title' => $block->getTitle($localeName),
    'content' => $block->getContent($localeName),
    'availableTpls' => $availableTpls
  ];
}

$handlerOutputData['compositePage'] = [
  'id' => $compositePage->getID(),
  'name' => $compositePage->getName(),
  'title' => $compositePage->getTitle($localeName),
  'SEOTitle' => $compositePage->getSEOTitle($localeName),
  'SEODescription' => $compositePage->getSEODescription($localeName),
  'keywords' => $compositePage->getKeywords($localeName),
  'isPublished' => $compositePage->isPublished(),
  'publishedUnixTimestamp' => $compositePage->getPublishedUnixTimestamp(),
  'blocks' => $blocksData
];

$handlerMessage = $CMSCore->locale->getSingleValueByKey('API_GET_DATA_SUCCESS');
$handlerStatusCode = 1;