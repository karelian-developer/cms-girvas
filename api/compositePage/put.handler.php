<?php

use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePageBlock as CompositePageBlock;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

$pageID = $CMSCore->urlp->getPath(2) ?? null;

// ============================================================
// 1. СОЗДАНИЕ БЛОКА В СУЩЕСТВУЮЩЕЙ СТРАНИЦЕ
// ============================================================
if ($pageID && $CMSCore->urlp->getPath(3) === 'block') {
  if (!CompositePage::existsByID($CMSCore, (int)$pageID)) {
    $handlerMessage = 'Страница не найдена.';
    $handlerStatusCode = 0;
    return;
  }

  $type = $_PUT['block_type'] ?? 'text';
  $locale = $_PUT['locale'] ?? 'ru_RU';
  $title = $_PUT['block_title'] ?? '';
  $content = $_PUT['block_content'] ?? '';

  // Получаем максимальный sortOrder
  $compositePage = new CompositePage($CMSCore, (int)$pageID);
  $blocks = $compositePage->getBlocks(['sortOrder']);
  $maxSortOrder = 0;
  foreach ($blocks as $b) {
    $maxSortOrder = max($maxSortOrder, $b->getSortOrder());
  }

  $block = CompositePageBlock::create(
    $CMSCore,
    (int)$pageID,
    $type,
    null,
    $maxSortOrder + 1,
    [$locale => ['title' => $title, 'content' => $content]]
  );

  if ($block) {
    $handlerOutputData['block'] = [
      'id' => $block->getID(),
      'type' => $block->getType(),
      'title' => $title,
      'content' => $content,
      'availableTpls' => [] // Можно продублировать логику из get, если нужно сразу обновлять
    ];
    $handlerMessage = 'Блок создан.';
    $handlerStatusCode = 1;
  } else {
    $handlerMessage = 'Ошибка создания блока.';
    $handlerStatusCode = 0;
  }
  return;
}

// ============================================================
// 2. СОЗДАНИЕ НОВОЙ СТРАНИЦЫ
// ============================================================
if (!$pageID) {
  $name = $_PUT['compositePage_name'] ?? '';
  if (empty($name) || CompositePage::existsByName($CMSCore, $name)) {
    $handlerMessage = 'Имя пустое или уже существует.';
    $handlerStatusCode = 0;
    return;
  }

  $texts = [];
  $CMSLocalesNames = $CMSCore->getArrayLocalesNames();
  foreach ($CMSLocalesNames as $localeName) {
    $CMSLocale = new CMSLocale($CMSCore, $localeName);
    $CMSLocale->setTypeName('handler');
    $CMSLocale->initPathes();
    $iso = $CMSLocale->getISO639(2);

    $titleKey = 'compositePage_title_' . $iso;
    if (array_key_exists($titleKey, $_PUT)) {
      $texts[$localeName] = [
        'title' => str_replace('\'', '"', $_PUT[$titleKey]),
        'SEOTitle' => str_replace('\'', '"', $_PUT['compositePage_seo_title_' . $iso] ?? ''),
        'SEODescription' => str_replace('\'', '"', $_PUT['compositePage_seo_description_' . $iso] ?? ''),
        'keywords' => preg_split('/\s*[\,]+\s*/', $_PUT['compositePage_keywords_' . $iso] ?? '', -1, PREG_SPLIT_NO_EMPTY)
      ];
    }
  }

  $metadata = [
    'isHomePage' => (bool) ($_PUT['compositePage_is_home'] ?? false),
    'urlPrefixEnabled' => (bool) ($_PUT['compositePage_url_prefix'] ?? false),
  ];

  if (isset($_PUT['compositePage_header_template'])) {
    $metadata['headerTemplate'] = trim($_PUT['compositePage_header_template']);
  }

  if (isset($_PUT['compositePage_main_template'])) {
    $metadata['mainTemplate'] = trim($_PUT['compositePage_main_template']);
  }
  
  if (isset($_PUT['compositePage_footer_template'])) {
    $metadata['footerTemplate'] = trim($_PUT['compositePage_footer_template']);
  }

  if (isset($_PUT['compositePage_css_template'])) {
    $metadata['cssTemplate'] = trim($_PUT['compositePage_css_template']);
  }

  if (isset($_PUT['compositePage_header_css_template'])) {
    $metadata['headerCssTemplate'] = trim($_PUT['compositePage_header_css_template']);
  }

  if (isset($_PUT['compositePage_main_css_template'])) {
    $metadata['mainCssTemplate'] = trim($_PUT['compositePage_main_css_template']);
  }

  if (isset($_PUT['compositePage_footer_css_template'])) {
    $metadata['footerCssTemplate'] = trim($_PUT['compositePage_footer_css_template']);
  }
  
  if (isset($_PUT['compositePage_navigation_css_template'])) {
    $metadata['navigationCssTemplate'] = trim($_PUT['compositePage_navigation_css_template']);
  }

  $compositePage = CompositePage::create($CMSCore, $name, 1, $texts, $metadata);

  if ($compositePage) {
    $handlerOutputData['compositePage']['id'] = $compositePage->getID();
    $handlerMessage = 'Страница создана.';
    $handlerStatusCode = 1;
  } else {
    $handlerMessage = 'Ошибка создания страницы.';
    $handlerStatusCode = 0;
  }
}