<?php

use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePageBlock as CompositePageBlock;

if (!defined('IS_NOT_HACKED')) {
  http_response_code(503);
  die('An attempted hacker attack has been detected.');
}

$pageID = $CMSCore->urlp->getPath(2) ?? null;

// ============================================================
// УДАЛЕНИЕ БЛОКА
// ============================================================
if ($pageID && $CMSCore->urlp->getPath(3) === 'block') {
  $blockID = (int) $CMSCore->urlp->getPath(4);
  if (CompositePageBlock::existsByID($CMSCore, $blockID)) {
    $block = new CompositePageBlock($CMSCore, $blockID);
    $block->delete();
    $handlerMessage = 'Блок удален.';
    $handlerStatusCode = 1;
  } else {
    $handlerMessage = 'Блок не найден.';
    $handlerStatusCode = 0;
  }
  return;
}

// ============================================================
// УДАЛЕНИЕ СТРАНИЦЫ
// ============================================================
if ($pageID && CompositePage::existsByID($CMSCore, (int)$pageID)) {
  $compositePage = new CompositePage($CMSCore, (int) $pageID);
  if ($compositePage->delete()) {
    $handlerMessage = 'Страница удалена.';
    $handlerStatusCode = 1;
    $handlerOutputData['redirect'] = '/admin/composite-pages';
  } else {
    $handlerMessage = 'Ошибка удаления.';
    $handlerStatusCode = 0;
  }
} else {
  $handlerMessage = 'Страница не найдена.';
  $handlerStatusCode = 0;
}