<?php

use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePageBlock as CompositePageBlock;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

$pageID = $CMSCore->urlp->getPath(2) ?? 0;

// ============================================================
// 0. СОХРАНЕНИЕ ПОРЯДКА БЛОКОВ (вместе с формой)
// ============================================================
if (isset($_PATCH['block_ids'])) {
  $blockIDs = json_decode($_PATCH['block_ids'], true);
  if (is_array($blockIDs) && $pageID > 0) {
    CompositePageBlock::reorder($CMSCore, (int)$pageID, $blockIDs);
  }
}

// ============================================================
// 1. СОХРАНЕНИЕ ОТДЕЛЬНОГО БЛОКА
// ============================================================
if ($CMSCore->urlp->getPath(3) === 'block') {
  $blockID = (int) $CMSCore->urlp->getPath(4);
  if (!CompositePageBlock::existsByID($CMSCore, $blockID)) {
    $handlerMessage = 'Блок не найден.';
    $handlerStatusCode = 0;
    return;
  }
  
  $block = new CompositePageBlock($CMSCore, $blockID);
  $block->initData(['texts']);
  
  $locale = $_PATCH['locale'] ?? 'ru_RU';
  $texts = $block->getTexts() ?: [];
  $texts[$locale] = [
    'title' => $_PATCH['block_title'] ?? '',
    'content' => $_PATCH['block_content'] ?? ''
  ];
  
  $updateData = ['texts' => $texts];
  if (isset($_PATCH['block_tpl'])) {
    $updateData['tpl'] = empty($_PATCH['block_tpl']) ? null : $_PATCH['block_tpl'];
  }
  
  if ($block->update($updateData)) {
    $handlerMessage = 'Блок сохранен.';
    $handlerStatusCode = 1;
  } else {
    $handlerMessage = 'Ошибка сохранения блока.';
    $handlerStatusCode = 0;
  }
  return;
}

// ============================================================
// 2. ОБНОВЛЕНИЕ САМОЙ СТРАНИЦЫ (Тексты, SEO, Публикация)
// ============================================================
if (CompositePage::existsByID($CMSCore, (int) $pageID)) {
  $compositePage = new CompositePage($CMSCore, (int) $pageID);
  $compositePage->initData(['texts', 'metadata', 'name']);
  
  $pageData = [];

  // Обработка технического наименования (name)
  if (isset($_PATCH['compositePage_name'])) {
    $newName = trim($_PATCH['compositePage_name']);
    $currentName = $compositePage->getName();

    if ($newName !== '' && $newName !== $currentName) {
      if (CompositePage::existsByName($CMSCore, $newName)) {
        $handlerMessage = 'Страница с таким наименованием уже существует.';
        $handlerStatusCode = 0;
        return;
      }

      $pageData['name'] = $newName;
    }
  }
  
  // Обработка кнопки "Опубликовать"
  if (isset($_PATCH['compositePage_is_published'])) {
    $pageData['metadata']['isPublished'] = (bool) $_PATCH['compositePage_is_published'];
    $pageData['metadata']['publishedUnixTimestamp'] = time();
  }
  
  // Планировщик
  if (isset($_PATCH['compositePage_published_timestamp'])) {
    $pageData['metadata']['publishedUnixTimestamp'] = strtotime(str_replace('T', ' ', $_PATCH['compositePage_published_timestamp']));
  }

  // Обработка текстов и SEO
  $texts = [];
  $CMSLocalesNames = $CMSCore->getArrayLocalesNames();
  foreach ($CMSLocalesNames as $localeName) {
    $CMSLocale = new CMSLocale($CMSCore, $localeName);
    $CMSLocale->setTypeName('handler');
    $CMSLocale->initPathes();
    $iso = $CMSLocale->getISO639(2);

    $titleKey = 'compositePage_title_' . $iso;
    if (array_key_exists($titleKey, $_PATCH)) {
      $texts[$localeName] = [
        'title' => str_replace('\'', '"', $_PATCH[$titleKey]),
        'SEOTitle' => str_replace('\'', '"', $_PATCH['compositePage_seo_title_' . $iso] ?? ''),
        'SEODescription' => str_replace('\'', '"', $_PATCH['compositePage_seo_description_' . $iso] ?? ''),
        'keywords' => preg_split('/\s*[\,]+\s*/', $_PATCH['compositePage_keywords_' . $iso] ?? '', -1, PREG_SPLIT_NO_EMPTY)
      ];
    }
  }
  
  if (!empty($texts)) {
    $pageData['texts'] = $texts;
  }

  if (!isset($pageData['metadata'])) {
    $pageData['metadata'] = [];
  }

  if (isset($_PATCH['compositePage_header_template'])) {
    $pageData['metadata']['headerTemplate'] = trim($_PATCH['compositePage_header_template']);
  }

  if (isset($_PATCH['compositePage_main_template'])) {
    $pageData['metadata']['mainTemplate'] = trim($_PATCH['compositePage_main_template']);
  }

  if (isset($_PATCH['compositePage_footer_template'])) {
    $pageData['metadata']['footerTemplate'] = trim($_PATCH['compositePage_footer_template']);
  }

  if (isset($_PATCH['compositePage_css_template'])) {
    $pageData['metadata']['cssTemplate'] = trim($_PATCH['compositePage_css_template']);
  }

  if (isset($_PATCH['compositePage_header_css_template'])) {
    $pageData['metadata']['headerCssTemplate'] = trim($_PATCH['compositePage_header_css_template']);
  }

  if (isset($_PATCH['compositePage_main_css_template'])) {
    $pageData['metadata']['mainCssTemplate'] = trim($_PATCH['compositePage_main_css_template']);
  }

  if (isset($_PATCH['compositePage_footer_css_template'])) {
    $pageData['metadata']['footerCssTemplate'] = trim($_PATCH['compositePage_footer_css_template']);
  }
  
  if (isset($_PATCH['compositePage_navigation_css_template'])) {
    $pageData['metadata']['navigationCssTemplate'] = trim($_PATCH['compositePage_navigation_css_template']);
  }

  $pageData['metadata']['isHomePage'] = (bool) ($_PATCH['compositePage_is_home'] ?? false);
  $pageData['metadata']['urlPrefixEnabled'] = (bool) ($_PATCH['compositePage_url_prefix'] ?? false);
  
  if (!empty($pageData) && $compositePage->update($pageData)) {
    $handlerMessage = 'Страница успешно обновлена.';
    $handlerStatusCode = 1;
  } else {
    $handlerMessage = 'Ошибка обновления или нет данных.';
    $handlerStatusCode = 1;
  }
} else {
  $handlerMessage = 'Страница не найдена.';
  $handlerStatusCode = 0;
}