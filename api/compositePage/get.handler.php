<?php

use \core\PHPLibrary\CompositePage as CompositePage;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

$pageID = $CMSCore->urlp->getPath(2) ?? 0;

if (!is_numeric($pageID)) {
  $handlerMessage = 'API ERROR: Invalid Page ID';
  $handlerStatusCode = 0;
  return;
}

if (CompositePage::existsByID($CMSCore, (int) $pageID)) {
  $compositePage = new CompositePage($CMSCore, (int) $pageID);
  $compositePage->initData(['*']);

  $localeName = $_GET['locale'] ?? $CMSCore->locale->getName();
  
  $blocksData = [];
  $blocks = $compositePage->getBlocks();

  // Получаем имя темы из конфигуратора (надёжный путь без инициализации Theme)
  $themeBaseName = $CMSCore->configurator->existsDatabaseEntryValue('base_template')
    ? $CMSCore->configurator->getDatabaseEntryValue('base_template')
    : 'default';

  $directory = CMS_ROOT_DIRECTORY . '/themes/admin/' . $themeBaseName . '/templates/block';
  // Если не нашли в admin-теме — смотрим в активной теме сайта
  if (!is_dir($directory)) {
    $directory = CMS_ROOT_DIRECTORY . '/themes/' . $themeBaseName . '/templates/block';
  }

  $availableTpls = [];
  if (is_dir($directory)) {
    foreach (glob($directory . '/*.tpl') as $file) {
      $availableTpls[] = basename($file);
    }
    sort($availableTpls);
  }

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
} else {
  $handlerMessage = 'API ERROR: Page not found.';
  $handlerStatusCode = 0;
}