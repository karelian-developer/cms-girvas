<?php

/**
 * CMS «ГИРВАС»
 *
 * Включена в Реестр российского программного обеспечения Минцифры РФ
 * Реестровый номер: №25012 от 27.11.2024
 *
 * @link        https://gitflic.ru/project/garbalo/cms-girvas Репозиторий продукта
 * @link        https://cms-girvas.ru Сайт продукта
 *
 * @copyright   Copyright (c) 2021 - 2027, ИП Шестаков А.Р., «Карельский разработчик» (https://карельский-разработчик.рф/)
 * Все права защищены.
 *
 * @license     https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 * @author      Андрей Шестаков <andrey.shestakov@karelian-developer.ru>
 *
 * @support     support@karelian-developer.ru
 */

namespace core\PHPLibrary\Page\Admin;

use \core\PHPLibrary\InterfacePage as InterfacePage;
use \core\PHPLibrary\SystemCore as SystemCore;
use \core\PHPLibrary\User as User;
use \core\PHPLibrary\UserGroup as UserGroup;
use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePageBlock as CompositePageBlock;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;
use \core\PHPLibrary\Page as Page;
use \core\PHPLibrary\TraitPage as TraitPage;
use \DOMDocument as DOMDocument;

class PageCompositePage implements InterfacePage
{
  use TraitPage;

  const LANG_PAGE_NAVIGATION_LABLE_TEMPLATE = 'PAGE_COMPOSITE_PAGE_NAVIGATION_%s_LABEL';

  public SystemCore $CMSCore;
  public Page $page;
  public string $assembled = '';
  public array $navigationSubsections = [
    'back' => [
      'name' => 'back',
      'iconName' => 'back',
      'link' => '/compositePages',
      'permanent' => true,
      'isActive' => false,
      'permission' => 'hasPermissionEditorCompositePagesEdit',
    ],
  ];

  public function __construct(SystemCore $CMSCore, Page $page)
  {
    $this->CMSCore = $CMSCore;
    $this->page = $page;
  }

  /**
   * Получить группу текущего авторизованного пользователя админки
   *
   * @return UserGroup|null
   */
  private function getCurrentUserGroup() : ?UserGroup
  {
    /** @var User|null $user */
    $user = $this->CMSCore->client->getUser(2);
    if ($user === null) {
      return null;
    }

    $user->initData(['metadata']);

    /** @var UserGroup|null $userGroup */
    $userGroup = $user->getGroup();
    if ($userGroup === null) {
      return null;
    }

    $userGroup->initData(['permissions']);

    return $userGroup;
  }

  /**
   * Проверить, есть ли у текущего пользователя право редактирования сборных страниц
   *
   * @return bool
   */
  private function currentUserCanEditCompositePages() : bool
  {
    $userGroup = $this->getCurrentUserGroup();

    return $userGroup !== null
      && method_exists($userGroup, 'hasPermissionEditorCompositePagesEdit')
      && $userGroup->hasPermissionEditorCompositePagesEdit();
  }

  /**
   * Собрать страницу ошибки и подменить итоговую сборку
   *
   * @param int $httpCode
   *
   * @return void
   */
  private function assemblyError(int $httpCode) : void
  {
    http_response_code($httpCode);

    $pageError = new PageError($this->CMSCore, $this->page, $httpCode);
    $pageError->assembly();
    $this->assembled = $pageError->assembled;
  }

  /**
   * Инициализация подразделов
   *
   * @return void
   */
  public function initSubnavigation() : void
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      return;
    }

    if (!$this->currentUserCanEditCompositePages()) {
      return;
    }

    $themeSource =& $this->CMSCore->theme->core->source;
    $this->initAdminPanelSubnavigation($this->CMSCore, $themeSource);
  }

  /**
   * Получить список доступных TPL-шаблонов блоков для текущей темы
   *
   * @return string[]
   */
  private function getAvailableBlockTemplates() : array
  {
    $themeName = $this->CMSCore->configurator->existsDatabaseEntryValue('base_template')
      ? $this->CMSCore->configurator->getDatabaseEntryValue('base_template')
      : 'default';

    // Ищем в теме сайта (base)
    $directory = CMS_ROOT_DIRECTORY . '/themes/base/' . $themeName . '/templates/page/compositePage/blocks';

    if (!is_dir($directory)) {
      return [];
    }

    $templates = [];
    foreach (glob($directory . '/*.tpl') as $file) {
      $templates[] = basename($file);
    }

    sort($templates);

    return $templates;
  }

  /**
   * Собрать HTML для одного блока в редакторе
   *
   * @param CompositePageBlock $block
   * @param string $localeName
   * @return string
   */
  private function assemblyBlockEditorElement(CompositePageBlock $block, string $localeName) : string
  {
    $availableTemplates = $this->getAvailableBlockTemplates();

    $tplOptions = ['<option value="">' . htmlspecialchars('По умолчанию', ENT_QUOTES, 'UTF-8') . '</option>'];
    foreach ($availableTemplates as $tplName) {
      $isSelected = $block->hasCustomTPL() && $block->getTPL() === $tplName;

      $tplOptions[] = sprintf(
        '<option value="%s"%s>%s</option>',
        htmlspecialchars($tplName, ENT_QUOTES, 'UTF-8'),
        $isSelected ? ' selected' : '',
        htmlspecialchars($tplName, ENT_QUOTES, 'UTF-8')
      );
    }

    return ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme,
      'templates/page/compositePage/block.tpl',
      [
        'BLOCK_ID' => (string) $block->getID(),
        'BLOCK_TYPE' => htmlspecialchars($block->getType(), ENT_QUOTES, 'UTF-8'),
        'BLOCK_SORT_ORDER' => (string) $block->getSortOrder(),
        'BLOCK_TPL_OPTIONS' => implode('', $tplOptions),
        'BLOCK_TITLE' => htmlspecialchars($block->getTitle($localeName), ENT_QUOTES, 'UTF-8'),
        'BLOCK_CONTENT' => htmlspecialchars($block->getContent($localeName), ENT_QUOTES, 'UTF-8'),
      ]
    );
  }

    /**
   * Сборка
   * 
   * @return void
   */
  public function assembly() : void
  {
    if (!$this->CMSCore->isComponentEnabled('compositePages')) {
      $this->assemblyError(403);
      return;
    }

    if (!$this->currentUserCanEditCompositePages()) {
      $this->assemblyError(403);
      return;
    }

    $this->CMSCore->theme->addStyle(['href' => 'styles/page/compositePage.css', 'rel' => 'stylesheet']);
    $this->CMSCore->theme->addStyle(['href' => 'styles/nadvoTE.css', 'rel' => 'stylesheet']);

    $localeData = $this->CMSCore->locale->getData();
    $localeName = $this->CMSCore->locale->getName();

    $compositePage = null;
    if ($this->CMSCore->urlp->getPath(2) !== null) {
      $compositePageID = is_numeric($this->CMSCore->urlp->getPath(2))
        ? (int) $this->CMSCore->urlp->getPath(2)
        : 0;

      $compositePage = CompositePage::existsByID($this->CMSCore, $compositePageID)
        ? new CompositePage($this->CMSCore, $compositePageID)
        : null;

      if ($compositePage !== null) {
        $compositePage->initData(['id', 'texts', 'name', 'metadata']);
      } else {
        $this->assemblyError(404);
        return;
      }
    }

    $metadata = [];

    if ($compositePage !== null && property_exists($compositePage, 'metadata')) {
      $metadata = json_decode($compositePage->metadata, true) ?: [];
    }

    $headerTemplate = $metadata['headerTemplate'] ?? '';
    $mainTemplate = $metadata['mainTemplate'] ?? '';
    $footerTemplate = $metadata['footerTemplate'] ?? '';

    $cssTemplate = $metadata['cssTemplate'] ?? '';
    $headerCssTemplate = $metadata['headerCssTemplate'] ?? '';
    $mainCssTemplate = $metadata['mainCssTemplate'] ?? '';
    $footerCssTemplate = $metadata['footerCssTemplate'] ?? '';
    $navigationCssTemplate = $metadata['navigationCssTemplate'] ?? '';
    
    // Значения по умолчанию
    $isHomePage = !empty($metadata['isHomePage']);
    $urlPrefixEnabled = array_key_exists('urlPrefixEnabled', $metadata) 
      ? (bool) $metadata['urlPrefixEnabled'] 
      : true;

    $templatesAssembled = [];
    $templatesEditorAssembled = [];

    $templateContent = ThemeCollector::getTemplateFileContent(
      $this->CMSCore->theme,
      'templates/page/compositePage.tpl'
    );

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_ID')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_ID',
        $compositePage !== null ? $compositePage->getID() : 0
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_TITLE')) {
      $value = $compositePage !== null ? $compositePage->getTitle($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_TITLE',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_SEO_TITLE')) {
      $value = $compositePage !== null ? $compositePage->getSEOTitle($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_SEO_TITLE',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_SEO_DESCRIPTION')) {
      $value = $compositePage !== null ? $compositePage->getSEODescription($localeName) : '';

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_SEO_DESCRIPTION',
        str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
        )
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_KEYWORDS')) {
      $value = $compositePage !== null ? $compositePage->getKeywords($localeName) : [];

      $valueArray = array_map(function ($item) {
        return str_replace(
          ThemeCollector::DECODED_ENTITIES,
          ThemeCollector::SAFE_SYMBOLS,
          htmlspecialchars($item, ENT_QUOTES, 'UTF-8')
        );
      }, $value);

      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_KEYWORDS',
        implode(', ', $valueArray)
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_NAME')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_NAME',
        $compositePage !== null ? $compositePage->getName() : ''
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_FORM_METHOD')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_FORM_METHOD',
        $compositePage !== null ? 'PATCH' : 'PUT'
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_PUBLISHED_TIMESTAMP')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_PUBLISHED_TIMESTAMP',
        $compositePage !== null
          ? date('Y-m-d\TH:i', $compositePage->getPublishedUnixTimestamp())
          : date('Y-m-d\TH:i', time())
      );
    }

    // === ЧЕКБОКСЫ: Стартовая страница ===
    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_IS_HOME_CHECKED_VALUE')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_IS_HOME_CHECKED_VALUE',
        $isHomePage ? 'checked' : ''
      );
    }
    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_IS_HOME_VALUE')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_IS_HOME_VALUE',
        $isHomePage ? '1' : '0'
      );
    }

    // === ЧЕКБОКСЫ: Префикс URL ===
    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_URL_PREFIX_CHECKED_VALUE')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_URL_PREFIX_CHECKED_VALUE',
        $urlPrefixEnabled ? 'checked' : ''
      );
    }
    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_URL_PREFIX_VALUE')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_URL_PREFIX_VALUE',
        $urlPrefixEnabled ? '1' : '0'
      );
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_HEADER_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_HEADER_TEMPLATE', htmlspecialchars($headerTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_MAIN_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_MAIN_TEMPLATE', htmlspecialchars($mainTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_FOOTER_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_FOOTER_TEMPLATE', htmlspecialchars($footerTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_CSS_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_CSS_TEMPLATE', htmlspecialchars($cssTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_HEADER_CSS_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_HEADER_CSS_TEMPLATE', htmlspecialchars($headerCssTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_MAIN_CSS_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_MAIN_CSS_TEMPLATE', htmlspecialchars($mainCssTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_FOOTER_CSS_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_FOOTER_CSS_TEMPLATE', htmlspecialchars($footerCssTemplate, ENT_QUOTES, 'UTF-8'));
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_NAVIGATION_CSS_TEMPLATE')) {
      ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_NAVIGATION_CSS_TEMPLATE', htmlspecialchars($navigationCssTemplate, ENT_QUOTES, 'UTF-8'));
    }

    $blocks = $compositePage !== null ? $compositePage->getBlocks() : [];
    $blocksElements = [];

    foreach ($blocks as $block) {
      $blocksElements[] = $this->assemblyBlockEditorElement($block, $localeName);
    }

    if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_BLOCKS')) {
      ThemeCollector::addTemplateVariable(
        $templatesAssembled,
        'COMPOSITE_PAGE_BLOCKS',
        implode("\n", $blocksElements)
      );
    }

    $templatesAssembled['ADMIN_PANEL_PAGE_NAME'] = 'composite-page';

    /** @var string $site_page Содержимое шаблона страницы */
    $this->assembled = ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme,
      'templates/page/compositePage.tpl',
      $templatesAssembled
    );
  }
}