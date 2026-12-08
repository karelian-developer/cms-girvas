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
use \core\PHPLibrary\SystemCore as CMSCore;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\CoreInterface as CoreInterface;
use \core\PHPLibrary\User as User;
use \core\PHPLibrary\UserGroup as UserGroup;
use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePages as CompositePages;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;
use \core\PHPLibrary\Page as Page;
use \core\PHPLibrary\TraitPage as TraitPage;
use \core\PHPLibrary\Pagination as Pagination;
use \DOMDocument as DOMDocument;

/**
 * Страница со списком сборных страниц
 */
class PageCompositePages implements InterfacePage
{
  use TraitPage;

  const LANG_PAGE_NAVIGATION_LABLE_TEMPLATE = 'PAGE_CONTENT_NAVIGATION_%s_LABEL';

  /**
   * Допустимые правила сортировки
   */
  private const ALLOWED_SORT_RULES = [
    'by_createdtimestamp_increase',
    'by_createdtimestamp_decrease',
    'by_updatedtimestamp_increase',
    'by_updatedtimestamp_decrease',
    'by_alphabet_increase',
    'by_alphabet_decrease',
  ];

  public CoreInterface $CMSCore;
  public Page $page;
  public string $assembled = '';
  public array $navigationSubsections = [
    'index' => [
      'name' => 'index',
      'iconName' => 'index',
      'link' => '/',
      'permanent' => true,
      'isActive' => false,
      'permission' => null,
    ],
    'entries' => [
      'name' => 'entries',
      'iconName' => 'entries',
      'link' => '/entries',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesEdit',
    ],
    'pages' => [
      'name' => 'pages',
      'iconName' => 'pages',
      'link' => '/pages',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorPagesStaticEdit',
    ],
    'compositePages' => [
      'name' => 'compositePages',
      'iconName' => 'compositePages',
      'link' => '/compositePages',
      'permanent' => false,
      'isActive' => true,
      'permission' => 'hasPermissionEditorCompositePagesEdit',
    ],
    'categories' => [
      'name' => 'categories',
      'iconName' => 'entriesCategories',
      'link' => '/entriesCategories',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesCategoriesEdit',
    ],
    'comments' => [
      'name' => 'comments',
      'iconName' => 'entriesComments',
      'link' => '/entriesComments',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionModerEntriesCommentsManagement',
    ],
    'samples' => [
      'name' => 'samples',
      'iconName' => 'entriesSamples',
      'link' => '/entriesSamples',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorEntriesEdit',
    ],
    'forms' => [
      'name' => 'forms',
      'iconName' => 'forms',
      'link' => '/forms',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionAdminFormsManagement',
    ],
    'blocks' => [
      'name' => 'blocks',
      'iconName' => 'contentBlocks',
      'link' => '/contentBlocks',
      'permanent' => false,
      'isActive' => false,
      'permission' => 'hasPermissionEditorContentBlocksEdit',
    ]
  ];

  /**
   * __construct
   * 
   * @param CoreInterface $CMSCore
   * @param Page $page
   */
  public function __construct(CoreInterface $CMSCore, Page $page)
  {
    $this->CMSCore = $CMSCore;
    $this->page = $page;
  }

  /**
   * Получить группу текущего авторизованного пользователя админки
   * 
   * @return ?UserGroup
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
   * Отфильтровать подразделы по правам текущего пользователя и состоянию компонентов ядра
   *
   * @param UserGroup $userGroup
   *
   * @return void
   */
  private function filterSubsections(UserGroup $userGroup) : void
  {
    foreach ($this->navigationSubsections as $index => $subsection) {
      $permission = $subsection['permission'] ?? null;

      if ($permission !== null) {
        $allowed = method_exists($userGroup, $permission) && $userGroup->{$permission}();
        if (!$allowed) {
          unset($this->navigationSubsections[$index]);
          continue;
        }
      }

      $componentName = null;
      switch ($subsection['name']) {
        case 'entries':
        case 'categories':
        case 'comments':
        case 'samples':
          $componentName = 'entries';
          break;
        case 'pages':
          $componentName = 'pagesStatic';
          break;
        case 'compositePages':
          $componentName = 'compositePages';
          break;
      }

      if ($componentName !== null && !$this->CMSCore->isComponentEnabled($componentName)) {
        unset($this->navigationSubsections[$index]);
      }
    }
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

    /** @var UserGroup|null $userGroup */
    $userGroup = $this->getCurrentUserGroup();
    if ($userGroup === null) {
      return;
    }

    $hasAnyAccess = (method_exists($userGroup, 'hasAnyEditorPermission')
        && $userGroup->hasAnyEditorPermission())
      || $userGroup->hasPermissionModerEntriesCommentsManagement()
      || $userGroup->hasPermissionAdminFormsManagement();

    if (!$hasAnyAccess) {
      return;
    }

    $this->filterSubsections($userGroup);

    $themeSource =& $this->CMSCore->theme->core->source;
    $this->initAdminPanelSubnavigation($this->CMSCore, $themeSource);
  }

  /**
   * Сборка списка локализаций для сборной страницы
   * 
   * @param array $localesData
   * 
   * @return string
   */
  private function assemblyLocalesItems(array $localesData) : string
  {
    $document = new DOMDocument('1.0', 'UTF-8');

    foreach ($localesData as $localeData) {
      $itemElement = $document->createElement('li', $localeData['title']);
      $itemElement->setAttribute('class', 'grid-table__locale');

      if (!empty($localeData['iconURL'])) {
        $iconElement = $document->createElement('img');
        $iconElement->setAttribute('class', 'grid-table__locale-icon');
        $iconElement->setAttribute('src', $localeData['iconURL']);
        $itemElement->prepend($iconElement);
      }

      $document->appendChild($itemElement);
    }

    return $document->saveHTML();
  }

  /**
   * Сборка query string для пагинации
   */
  private function buildQueryString(string $searchValue, string $sortRule) : string
  {
    $basePath = '/admin/compositePages';

    $parts = [];
    if ($searchValue !== '') {
      $parts[] = 'value=' . urlencode($searchValue);
    }
    $parts[] = 'sort=' . urlencode($sortRule);

    return $basePath . '?' . implode('&', $parts);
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

    $this->CMSCore->theme->addStyle(['href' => 'styles/page/compositePages.css', 'rel' => 'stylesheet']);

    $localeData = $this->CMSCore->locale->getData();
    $localeName = $this->CMSCore->locale->getName();

    $paginationItemCurrent = $this->CMSCore->urlp->getParam('pageNumber') !== null ? (int) $this->CMSCore->urlp->getParam('pageNumber') : 0;
    $paginationItemsOnPage = 12;

    // Поиск
    $searchValue = $this->CMSCore->urlp->getParam('value');
    $searchValue = $searchValue !== null ? trim(urldecode($searchValue)) : '';

    // Сортировка
    $sortRule = $this->CMSCore->urlp->getParam('sort') ?? 'by_createdtimestamp_decrease';
    if (!in_array($sortRule, self::ALLOWED_SORT_RULES, true)) {
      $sortRule = 'by_createdtimestamp_decrease';
    }

    $compositePagesTableItemsAssembled = [];

    $compositePages = new CompositePages($this->CMSCore);

    $compositePagesLocale = $this->CMSCore->getCMSLocale('admin');
    $compositePagesLocaleName = $compositePagesLocale->getName();

    $compositePagesObjects = $compositePages->getAll(
      ['limit' => [$paginationItemsOnPage, $paginationItemCurrent * $paginationItemsOnPage]],
      $searchValue,
      $sortRule
    );
    $compositePagesTotal = $compositePages->getCountTotal($searchValue);

    $pagination = new Pagination(
      $this->CMSCore,
      $compositePagesTotal,
      $paginationItemsOnPage,
      $paginationItemCurrent,
      $this->buildQueryString($searchValue, $sortRule),
      false
    );
    $pagination->assembly();

    unset($compositePages);

    foreach ($compositePagesObjects as $index => $object) {
      $object->initData(['id', 'texts', 'name', 'createdUnixTimestamp', 'updatedUnixTimestamp', 'metadata', 'authorID']);

      $createdDateTimestamp = $object->getCreatedUnixTimestamp();
      $publishedDateTimestamp = $object->getPublishedUnixTimestamp();
      $updatedDateTimestamp = $object->getUpdatedUnixTimestamp();

      $compositePageTitle = $object->getTitle($compositePagesLocaleName);
      $compositePageDescription = $object->getSEODescription($compositePagesLocaleName);

      $compositePageTitle = strip_tags($compositePageTitle);
      $compositePageDescription = strip_tags($compositePageDescription);

      $compositePageAuthor = $object->getAuthor();
      if ($compositePageAuthor !== null) {
        $compositePageAuthor->initData(['login']);
      }

      $compositePageBlocksCount = count($object->getBlocks(['id']));

      $completedLocalesData = $object->getCompletedLocalesData($this->CMSCore);
      $completedLocales = $this->assemblyLocalesItems($completedLocalesData);
      $compositePageSEOStatus = (!empty($object->getSEOTitle($compositePagesLocaleName)) || !empty($object->getSEODescription($compositePagesLocaleName)))
        ? '<span style="color: green;">Оптимизировано</span>'
        : '<span style="color: red;">Не оптимизировано</span>';

      $compositePageAuthorLogin = $compositePageAuthor !== null ? $compositePageAuthor->getLogin() : 'User deleted';

      $templatesAssembled = [];
      $templateContent = ThemeCollector::getTemplateFileContent(
        $this->CMSCore->theme,
        'templates/page/compositePages/tableItem.tpl'
      );

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_INDEX')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_INDEX', $index);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_ID')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_ID', $object->getID());
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_NAME')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_NAME', $object->getName());
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_TITLE')) {
        $value = $object->getTitle($localeName);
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

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_DESCRIPTION')) {
        $value = $object->getSEODescription($localeName);
        ThemeCollector::addTemplateVariable(
          $templatesAssembled,
          'COMPOSITE_PAGE_DESCRIPTION',
          str_replace(
            ThemeCollector::DECODED_ENTITIES,
            ThemeCollector::SAFE_SYMBOLS,
            htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
          )
        );
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_BLOCKS_COUNT')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_BLOCKS_COUNT', $compositePageBlocksCount);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_PUBLISHED_STATUS')) {
        $value = $object->isPublished() ? 'published' : 'not-published';
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_PUBLISHED_STATUS', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_URL')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_URL', $object->getURL());
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_AUTHOR_LOGIN')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_AUTHOR_LOGIN', $compositePageAuthorLogin);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_LOCALES_LIST')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_LOCALES_LIST', $completedLocales);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_SEO_STATUS')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_SEO_STATUS', $compositePageSEOStatus);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_CREATED_DATE_TIMESTAMP')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_CREATED_DATE_TIMESTAMP', date('d.m.Y H:i:s', $createdDateTimestamp));
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_PUBLISHED_DATE_TIMESTAMP')) {
        $value = $publishedDateTimestamp > 0 ? date('d.m.Y H:i:s', $publishedDateTimestamp) : '-';
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_PUBLISHED_DATE_TIMESTAMP', $value);
      }

      if (ThemeCollector::existsTemplateVariable($templateContent, 'COMPOSITE_PAGE_UPDATED_DATE_TIMESTAMP')) {
        ThemeCollector::addTemplateVariable($templatesAssembled, 'COMPOSITE_PAGE_UPDATED_DATE_TIMESTAMP', date('d.m.Y H:i:s', $updatedDateTimestamp));
      }

      $compositePagesTableItemsAssembled[] = ThemeCollector::assemblyFileContent(
        $this->CMSCore->theme,
        'templates/page/compositePages/tableItem.tpl',
        $templatesAssembled
      );
    }

    /** @var string $site_page Содержимое шаблона страницы */
    $this->assembled = ThemeCollector::assemblyFileContent(
      $this->CMSCore->theme, 'templates/page/compositePages.tpl',
      [
        'PAGE_COMPOSITE_PAGES_PAGINATION' => $pagination->assembled,
        'ADMIN_PANEL_PAGE_NAME' => 'composite-pages',
        'ADMIN_PANEL_COMPOSITE_PAGES_TABLE' => ThemeCollector::assemblyFileContent(
          $this->CMSCore->theme, 'templates/page/compositePages/table.tpl',
          [
            'ADMIN_PANEL_COMPOSITE_PAGES_TABLE_ITEMS' => implode($compositePagesTableItemsAssembled)
          ]
        ),
        'COMPOSITE_PAGES_SEARCH_VALUE' => htmlspecialchars($searchValue, ENT_QUOTES, 'UTF-8'),
        'COMPOSITE_PAGES_SORT_VALUE'   => htmlspecialchars($sortRule, ENT_QUOTES, 'UTF-8'),
      ]
    );
  }
}