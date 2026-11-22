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

namespace core\PHPLibrary;

use \core\PHPLibrary\ContentBlocks as ContentBlocks;
use \core\PHPLibrary\EntriesCategories as EntriesCategories;
use \core\PHPLibrary\Entities\Types\Content as EntityTypeContent;
use \core\PHPLibrary\Factories\Content as CMSContent;
use \core\PHPLibrary\SystemCore as SystemCore;
use \core\PHPLibrary\SystemCore\Locale as SystemCoreLocale;
use \core\PHPLibrary\SystemCore\FileConnector as SystemCoreFileConnector;
use \core\PHPLibrary\Template\EnumMetadata as ThemeEnumMetadata;
use \core\PHPLibrary\Template\EnumWeight as ThemeEnumWeight;
use \core\PHPLibrary\Template\Collector as ThemeCollector;
use \core\PHPLibrary\Template\InterfaceCore as ThemeInterfaceCore;
use \core\PHPLibrary\Template\Locale as ThemeLocale;
use \core\PHPLibrary\NadvoParse as NadvoParse;
use \DOMDocument as DOMDocument;

final class Template implements ThemeInterface
{
  public ThemeLocale $locale;
  public ThemeInterfaceCore $core;
  private string $path;
  private string $url;
  
  private array $contentBlocks = [];
  private array $styles = [];
  private array $scripts = [];

  private array $headLinks = [];

  private array $importantFiles = [
    'templates/html.tpl',
    'templates/header.tpl',
    'templates/main.tpl',
    'templates/footer.tpl',
    'templates/page.tpl',
    //'templates/page/entry.tpl',
    'templates/page/error.tpl',
    'templates/page/index.tpl',
    'metadata.json'
  ];

  private array $globalVars = [];
  
  /**
   * __construct
   *
   * @param  CoreInterface $CMSCore
   * @param  string $name
   * @param  string $category
   * 
   * @return void
   */
  public function __construct(
    public CoreInterface $CMSCore,
    private string $name = 'default',
    private string $category = 'base'
  ) {
    if ($this->CMSCore->urlp->getPath(0) !== 'install') {
      /** @var ThemeLocale Объект локализации шаблона */
      $this->locale = new ThemeLocale($this, $this->CMSCore->locale->getName());
    }

    /** @var string Абсолютный путь до корневой директории шаблона */
    $themePath = $this->category !== 'base' ? CMS_ROOT_DIRECTORY . '/themes/' . $this->category . '/' . $this->name : CMS_ROOT_DIRECTORY . '/themes/' . $this->name;
    /** @var string Относительный URL до корневой директории шаблона */
    $themeURL = $this->category !== 'base' ? 'themes/' . $this->category . '/' . $this->name : 'themes/' . $this->name;
    
    // Установка абсолютного пути до шаблона
    $this->setPath($themePath);
    // Установка относительного URL до шаблона
    $this->setURL($themeURL);
  }
  
  /**
   * Инициализация шаблона
   *
   * @return mixed
   */
  public function init() : mixed
  {
    $this->addStyle(['href' => 'default-base.css', 'rel' => 'preload', 'as' => 'style', 'onload' => 'this.rel=\'stylesheet\'', 'isCore' => true]);
    $this->addStyle(['href' => 'default-fonts.css', 'rel' => 'preload', 'as' => 'style', 'onload' => 'this.rel=\'stylesheet\'', 'isCore' => true]);
    $this->addStyle(['href' => 'default-interactive.css', 'rel' => 'preload', 'as' => 'style', 'onload' => 'this.rel=\'stylesheet\'', 'isCore' => true]);
    $this->addStyle(['href' => 'default-notifications.css', 'rel' => 'preload', 'as' => 'style', 'onload' => 'this.rel=\'stylesheet\'', 'isCore' => true]);

    if (
        !$this->CMSCore->isInstallerModeActive() &&
        $this->CMSCore->urlp->getPath(0) !== 'install'
      ) {
      $contentBlocksArray = (new ContentBlocks($this->CMSCore))->getAll();

      foreach ($contentBlocksArray as $contentBlock) {
        $contentBlock->initData(['metadata']);
        $this->addContentBlock($contentBlock);
      }
    }

    foreach ($this->CMSCore->deferredStyles as $data) {
      $this->addExternalStyle($data);
    }

    /** @var string $corePath Путь до файла ядра шаблона */
    $corePath = $this->getCorePath();
    /** @var string $coreClass Класс ядра шаблона */
    $coreClass = $this->getCoreClass();
    if (file_exists($corePath)) {
      require_once $corePath;
      
      /** @var InterfaceCore $core Объект класса, имплементированного от InterfaceCore */
      $core = $this->getCoreObject($coreClass);

      if ($core !== null) {
        /** @var InterfaceCore $core Объект класса, имплементированного от InterfaceCore */
        $this->core = $core;
        $this->core->assembly();

        return true;
      }
    }

    // Если ядро не было найдено - завершаем работу с ошибкой
    die('Template core "' . $coreClass . '" is not exists!');
  }
  
  /**
   * Получить наименование шаблона
   *
   * @return string
   */
  public function getName() : string
  {
    return $this->name;
  }

  /**
   * Получить заголовок шаблона
   */
  public function getTitle() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['title'] ?? '';
  }

  /**
   * Получить описание шаблона
   *
   * @return string
   */
  public function getDescription() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['description'] ?? '';
  }

  /**
   * Получить имя автора шаблона
   *
   * @return string
   */
  public function getAuthorName() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['authorName'] ?? '';
  }

  /**
   * Получить имя дизайнера шаблона
   *
   * @return string
   */
  public function getAuthorDesignerName() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['authorDesignerName'] ?? '';
  }

  /**
   * Получить имя дизайнера шаблона
   *
   * @return string
   */
  public function getAuthorLayoutName() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['authorLayoutName'] ?? '';
  }

  /**
   * Получить имя категории темы
   *
   * @return string
   */
  public function getCategoryName() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['categoryName'] ?? 'base';
  }

  /**
   * Получить имя типа темы
   *
   * @return string
   */
  public function getTypeName() : string
  {
    $metadata = $this->getMetadata();
    return $metadata['typeName'] ?? 'undefined';
  }

  /**
   * Получить заголовок типа темы
   *
   * @return string
   */
  public function getTypeTitle() : string
  {
    $CMSLocale = $this->CMSCore->locale;
    $localeData = $CMSLocale->getData();

    $typeName = $this->getTypeName();
    return $localeData['THEME_TYPE_' . strtoupper($typeName) . '_LABEL'] ?? '[???]';
  }

  /**
   * Получить величину размера шаблона
   *
   * @return int
   */
  public function getSizeValue() : int
  {
    $metadata = $this->getMetadata();

    if (isset($metadata['size'])) {
      return is_numeric($metadata['size']) ? (int) $metadata['size'] : 0;
    }

    return 0;
  }
  
  /**
   * Назначить наименование категории шаблона
   *
   * @param  mixed $themeName Наименование шаблона
   * 
   * @return void
   */
  public function setCategory(string $themeCategory) : void
  {
    $this->category = $themeCategory;
  }
  
  /**
   * Получить наименование категории шаблона
   *
   * @return string
   */
  public function getCategory() : string
  {
    return $this->category;
  }
  
  /**
   * Назначить наименование шаблона
   *
   * @param  mixed $themeName Наименование шаблона
   * 
   * @return void
   */
  public function setName(string $themeName) : void
  {
    $this->name = $themeName;
  }
  
  /**
   * Получить путь до шаблона
   *
   * @return string
   */
  public function getPath() : string
  {
    return $this->path;
  }
  
  /**
   * Получить URL до шаблона
   *
   * @return string
   */
  public function getURL() : string
  {
    return $this->url;
  }
  
  /**
   * Назначить путь до шаблона
   *
   * @param  string $themePath Путь до шаблона
   * 
   * @return void
   */
  public function setPath(string $themePath) : void
  {
    $this->path = $themePath;
  }
  
  /**
   * Назначить URL до шаблона
   *
   * @param  string $themeURL Путь до шаблона
   * 
   * @return void
   */
  public function setURL(string $themeURL) : void
  {
    $this->url = $themeURL;
  }

  /**
   * Получить URL превью шаблона
   */
  public function getPreviewURL() : string
  {
    return '/' . $this->getURL() . '/preview.png';
  }

  /**
   * Получить путь до скриншотов шаблона
   *
   * @return string
   */
  public function getScreenshotsPath() : string
  {
    return $this->getPath() . '/screenshots';
  }

  /**
   * Получить URL скриншотов шаблона
   *
   * @return string
   */
  public function getScreenshotsURL() : string
  {
    return '/' . $this->getURL() . '/screenshots';
  }

  /**
   * Получить массив скриншотов шаблона
   *
   * @return array
   */
  public function getScreenshotsArray() : array
  {
    $path = $this->getScreenshotsPath();
    return file_exists($path) ? array_diff(scandir($path), ['.', '..']) : [];
  }
  
  /**
   * Получить массив контент-блоков
   *
   * @return array
   */
  private function getContentBlocks() : array
  {
    return $this->contentBlocks;
  }
  
  /**
   * Получить массив стилей
   *
   * @return array
   */
  private function getStyles() : array
  {
    return $this->styles;
  }
  
  /**
   * Получить массив скриптов
   *
   * @return array
   */
  private function getScripts() : array
  {
    return $this->scripts;
  }
  
  /**
   * Добавить стиль в массив стилей
   *
   * @param array $data
   * 
   * @return void
   */
  public function addStyle(array $data) : void
  {
    $this->styles[] = $data;
  }
  
  /**
   * Добавить контент-блок в массив
   *
   * @param EntityTypeContent $contentBlock
   * 
   * @return void
   */
  public function addContentBlock(EntityTypeContent $contentBlock) : void {
    $blockSectionIntegrationName = $contentBlock->getSectionIntegrationName();
    $blockSectionIntegrationName = $blockSectionIntegrationName !== ''
      ? $blockSectionIntegrationName
      : 'undefined';

    if (!isset($this->contentBlocks[$blockSectionIntegrationName])) {
      $this->contentBlocks[$blockSectionIntegrationName] = [];
    }
    
    $this->contentBlocks[$blockSectionIntegrationName][] = $contentBlock;
  }
  
  /**
   * Добавить внешний скрипт в массив стилей
   *
   * @param array $data
   * 
   * @return void
   */
  public function addExternalStyle(array $data) : void
  {
    $data['isExternal'] = true;
    $this->styles[] = $data;
  }
  
  /**
   * Добавить скрипт в массив стилей
   *
   * @param array $data
   * @param bool $isCMSCore
   * 
   * @return void
   */
  public function addScript(array $data, bool $isCMSCore = false) : void
  {
    $data['isCMSCore'] = $isCMSCore;
    $this->scripts[] = $data;
  }
  
  /**
   * Добавить внешний скрипт в массив стилей
   *
   * @param array $data
   * 
   * @return void
   */
  public function addExternalScript(array $data) : void
  {
    $data['isExternal'] = true;
    $this->scripts[] = $data;
  }
  
  /**
   * Получить массив наименований обязательных файлов
   *
   * @return array
   */
  private function getImportantFiles() : array
  {
    return $this->importantFiles;
  }

  /**
   * Получить вес шаблона в байтах
   * 
   * @param Template $theme
   * @param ThemeEnumWeight $enumWeight
   * 
   * @return float
   */
  public static function getWeight(Template $theme, ThemeEnumWeight $enumWeight) : float
  {
    $themePath = $theme->getPath();
    $totalWeight = 0;
    
    $directoryFiles = array_diff(scandir($themePath), ['.', '..']);
    
    $callbackFunction = function(string $path, array $files, $callback, &$totalWeight) : void
    {
      foreach ($files as $file) {
        $filePath = $path . '/' . $file;

        if (is_dir($filePath)) {
          $directoryFiles = array_diff(scandir($filePath), ['.', '..']);
          $callback($filePath, $directoryFiles, $callback, $totalWeight);
        } else {
          $totalWeight += filesize($filePath);
        }
      }
    };

    $callbackFunction($themePath, $directoryFiles, $callbackFunction, $totalWeight);

    $totalWeight = match ($enumWeight) {
      ThemeEnumWeight::BYTES => $totalWeight,
      ThemeEnumWeight::KILOBYTES => $totalWeight / 1024,
      ThemeEnumWeight::MEGABYTES => $totalWeight / (1024 ^ 2),
      ThemeEnumWeight::GIGABYTES => $totalWeight / (1024 ^ 3),
      ThemeEnumWeight::TERABYTES => $totalWeight / (1024 ^ 4),
      ThemeEnumWeight::PETABYTES => $totalWeight / (1024 ^ 5),
      ThemeEnumWeight::EXABYTES => $totalWeight / (1024 ^ 6),
      ThemeEnumWeight::ZETTABYTES => $totalWeight / (1024 ^ 7),
      ThemeEnumWeight::YOTTABYTES => $totalWeight / (1024 ^ 8),
    };

    return $totalWeight;
  }
  
  /**
   * Проверка наличия обязательных файлов у шаблона
   *
   * @return bool
   */
  public function importantFilesExists() : bool
  {
    $themePath = $this->getPath();
    $importantFiles = $this->getImportantFiles();

    foreach ($importantFiles as $file) {
      $filePath = $themePath . '/' . $file;
      
      if (!file_exists($filePath)) {
        return false;
      }
    }

    return true;
  }
  
  /**
   * Добавить глобальную переменную
   *
   * @param  string $name
   * @param  string|int $value
   * 
   * @return void
   */
  public function addGlobalVariable(string $name, string|int $value) : void
  {
    $this->globalVars[$name] = $value;
  }

  public function assemblyGlobalVariables() : void {
    if (!empty($this->globalVars)) {
      $this->core->assembled = ThemeCollector::assembly($this->core->assembled, $this->globalVars);
    }
  }

  /**
   * Добавить каноническую ссылку
   *
   * @param string $href
   *
   * @return void
   */
  public function addLinkCanonical(string $href) : void
  {
    $this->headLinks[] = [
      'rel' => 'canonical',
      'href' => $href
    ];
  }

  /**
   * Получение имени ячейки метаданных
   * 
   * @param ThemeEnumMetadata $enumMetadata
   * 
   * @return string
   */
  public static function getMetadataName(ThemeEnumMetadata $enumMetadata) : string
  {
    return match ($enumMetadata) {
      ThemeEnumMetadata::AUTHOR_NAME => 'authorName',
      ThemeEnumMetadata::AUTHOR_CODE_NAME => 'authorCodeName',
      ThemeEnumMetadata::AUTHOR_CODE_SERVER_NAME => 'authorCodeServerName',
      ThemeEnumMetadata::AUTHOR_CODE_CLIENT_NAME => 'authorCodeClientName',
      ThemeEnumMetadata::AUTHOR_DESIGNER_NAME => 'authorDesignerName',
      ThemeEnumMetadata::AUTHOR_LAYOUT_NAME => 'authorLayoutName',
      ThemeEnumMetadata::AUTHOR_SITE_LINK => 'authorSiteLink',
      ThemeEnumMetadata::AUTHOR_SOCIAL_VK_LINK => 'authorSocialVKLink',
      ThemeEnumMetadata::AUTHOR_SOCIAL_OK_LINK => 'authorSocialOKLink',
      ThemeEnumMetadata::AUTHOR_SOCIAL_MAX_LINK => 'authorSocialMAXLink',
      ThemeEnumMetadata::AUTHOR_SOCIAL_TELEGRAM_LINK => 'authorSocialTelegramLink',
      ThemeEnumMetadata::CATEGORY_NAME => 'categoryName',
      ThemeEnumMetadata::TYPE_NAME => 'typeName',
      ThemeEnumMetadata::WEIGHT => 'size',
      ThemeEnumMetadata::DATETIME_CREATED_UNIX => 'datetimeCreatedUnix',
      ThemeEnumMetadata::DATETIME_UPDATED_UNIX => 'datetimeUpdatedUnix',
      ThemeEnumMetadata::VERSION => 'version',
      ThemeEnumMetadata::CMS_VERSION => 'CMSVersion',
      ThemeEnumMetadata::CMS_MODULES_DEPENDENCY => 'CMSModulesDependency',
      default => 'undefined'
    };
  }

  /**
   * Получить сборку шаблона ядра
   *
   * @return string
   */
  public function getCoreAssembled() : string
  {
    if (isset($this->core->assembled)) {
      
      if ($this->CMSCore->isInstallerModeActive()) {
        $siteTitle = 'Installation | ' . SystemCore::CMS_TITLE;
        $siteDescription = 'This site is not installed yet, but will be soon.';
        $siteKeywords = 'girvas';
        $siteCharset = 'UTF-8';
      } else {
        $CMSConfigurator = $this->CMSCore->configurator;
        $CMSLocale = $this->CMSCore->locale;

        $localeData = $CMSLocale->getData();
        $localeName = $CMSLocale->getName();

        $siteTitle = $CMSConfigurator->getMetaTitle() ?: $CMSConfigurator->getSiteTitle();
        $siteMetaTitle = $CMSConfigurator->getMetaTitle();
        $siteConfigTitle = $CMSConfigurator->getSiteTitle();
        $siteDescription = $CMSConfigurator->getMetaDescription() ?: $CMSConfigurator->getSiteDescription();
        $siteKeywords = $CMSConfigurator->getMetaKeywordsImploded() ?: $CMSConfigurator->getSiteKeywords();
        $siteCharset = $CMSConfigurator->getSiteCharset();
      }

      $nadvoParse = new NadvoParse();

      $systemStageDevelopingLabel = str_replace('-', '_', strtoupper($this->CMSCore->getCMSStageDeveloping()));

      $themeCategory = $this->getCategory();
      $themeVariablesArray = [
        // Стили веб-страницы в DOM-элементе HEAD
        'SITE_STYLES' => ThemeCollector::assemblyStyles($this, $this->getStyles()),
        // Скрипты веб-страницы в DOM-элементе HEAD
        'SITE_SCRIPTS' => ThemeCollector::assemblyScripts($this, $this->getScripts()),
        'SITE_TEMPLATE_URL' => $themeCategory !== 'base' ? '/themes/' . $themeCategory . '/' . $this->getName() : '/themes/' . $this->getName(),
        'SITE_THEME_URL' => $themeCategory !== 'base' ? '/themes/' . $themeCategory . '/' . $this->getName() : '/themes/' . $this->getName(),
        'SITE_TITLE' => $siteTitle,
        'SITE_CONFIG_TITLE' => $siteConfigTitle,
        'SITE_META_TITLE' => $siteMetaTitle,
        'SITE_DESCRIPTION' => $siteDescription,
        'SITE_KEYWORDS' => $siteKeywords,
        'SITE_CHARSET' => $siteCharset,
        'CMS_VERSION' => $this->CMSCore->getCMSVersion(),
        'CMS_VERSION_LABEL' => ThemeCollector::assembly(sprintf('{CMS_VERSION} {LANG:VERSION_%s_LABEL}', $systemStageDevelopingLabel), [
          'CMS_VERSION' => $this->CMSCore->getCMSVersion(),
        ]),
        'CMS_STAGE_DEVELOPING' => $this->CMSCore->getCMSStageDeveloping(),
        'CMS_TITLE' => $this->CMSCore->getCMSTitle(),
        'CMS_DOMAIN' => $this->CMSCore->getCMSDomain(),
        'CMS_DOMAIN_LINK' => $this->CMSCore->getCMSLink(),
        'CMS_PRODUCT_SITE_LINK' => $this->CMSCore::CMS_PRODUCT_SITE_LINK,
        'CMS_DEVELOPER_SITE_LINK' => $this->CMSCore::CMS_DEVELOPER_SITE_LINK,
        'CMS_DEVELOPER_TITLE' => $this->CMSCore::CMS_DEVELOPER_TITLE,
        'CMS_REESTR_DIGITAL_GOV_LINK' => $this->CMSCore::CMS_REESTR_DIGITAL_GOV_LINK,
        'CMS_COPYRIGHT' => $this->CMSCore->getCopyrightString(),
        'CMS_CSRF_TOKEN' => $this->CMSCore::generateCSRFToken()
      ];

      if (
        !$this->CMSCore->isInstallerModeActive() &&
        $this->CMSCore->urlp->getPath(0) !== 'install'
      ) {
        if (count($this->contentBlocks) > 0) {
          $requestURI = $_SERVER['REQUEST_URI'] ?? '';

          foreach ($this->contentBlocks as $sectionName => $sectionContentBlocks) {
            $contentBlocksAssembled = [];

            foreach ($sectionContentBlocks as $contentBlock) {
              $contentBlock->initData(['name', 'texts', 'metadata']);
              
              $contentBlockURLRule = $contentBlock->getURLRule();
              $contentBlockIsShowed = $contentBlockURLRule !== ''
                ? preg_match($contentBlockURLRule, $requestURI)
                : true;

              if ($contentBlockIsShowed) {
                $contentBlockType = $contentBlock->getType();
                $contentBlockName = $contentBlock->getName();
                $contentBlockTypeName = $contentBlockType->getTechnicalName();
                $contentBlockContent = $contentBlock->getContent($localeName);
                $contentBlockContentParsed = $nadvoParse->parse(htmlspecialchars($contentBlockContent, ENT_QUOTES, 'UTF-8'));

                $templateContentBlockVars = [
                  'BLOCK_TITLE' => $contentBlock->getTitle($localeName),
                  'BLOCK_CONTENT' => $contentBlockContentParsed
                ];

                if ($contentBlockTypeName === 'custom') {
                  $parts = preg_split('/[-_\s]+/', $contentBlockName);
                  $parts = array_map('ucfirst', $parts);
                  $parts[0] = lcfirst($parts[0]);
                  $contentBlockTPLName = implode('', $parts);
                }

                if ($contentBlockTypeName === 'empty') {
                  $contentBlockTPLName = 'default';
                }

                if ($contentBlockTypeName === 'categories') {
                  $contentBlockTPLName = 'categories';

                  // Получаем все категории записей
                  $categoriesArray = (new EntriesCategories($this->CMSCore))->getAll();

                  // Карта категорий по ID и индекс дочерних категорий по parentID
                  $categoriesMap = [];
                  $childrenByParent = [];

                  foreach ($categoriesArray as $category) {
                    $category->initData(['name', 'texts', 'metadata', 'parentID']);

                    $categoryID = $category->getID();
                    $parentID = $category->getParentID();

                    $categoriesMap[$categoryID] = $category;
                    $childrenByParent[$parentID][] = $category;
                  }

                  // Корневые категории — те, у которых parentID = 0 или родитель отсутствует
                  $rootCategories = [];
                  foreach ($categoriesMap as $categoryID => $category) {
                    $parentID = $category->getParentID();

                    if ($parentID === 0 || !isset($categoriesMap[$parentID])) {
                      $rootCategories[] = $category;
                    }
                  }

                  // Рекурсивная сборка DOM-списка категорий с учётом вложенности
                  $buildCategoriesList = function (
                    array $categories,
                    array $childrenByParent,
                    \DOMDocument $document,
                    string $localeName,
                    array &$visitedIDs,
                    int $depth = 0
                  ) use (&$buildCategoriesList): \DOMElement {
                    $listElement = $document->createElement('ul');
                    $listElement->setAttribute(
                      'class',
                      $depth > 0
                        ? 'categories-list categories-list--nested'
                        : 'categories-list'
                    );

                    foreach ($categories as $category) {
                      $categoryID = $category->getID();

                      // Защита от циклических ссылок в дереве категорий
                      if (in_array($categoryID, $visitedIDs, true)) {
                        continue;
                      }

                      $visitedIDs[] = $categoryID;

                      $categoryName = $category->getName();
                      $categoryTitle = $category->getTitle($localeName);
                      $categoryURL = $category->getURL();

                      $children = $childrenByParent[$categoryID] ?? [];
                      $hasChildren = !empty($children);

                      $itemElement = $document->createElement('li');
                      $itemElement->setAttribute(
                        'class',
                        $hasChildren
                          ? 'categories-list__item categories-list__item--has-children'
                          : 'categories-list__item'
                      );
                      $itemElement->setAttribute('data-category-id', (string) $categoryID);
                      $itemElement->setAttribute('data-category-name', $categoryName);

                      $linkElement = $document->createElement('a');
                      $linkElement->setAttribute('class', 'categories-list__link');
                      $linkElement->setAttribute('href', $categoryURL);
                      $linkElement->setAttribute('title', $categoryTitle);
                      $linkElement->appendChild($document->createTextNode($categoryTitle));

                      $itemElement->appendChild($linkElement);

                      if ($hasChildren) {
                        $childrenListElement = $buildCategoriesList(
                          $children,
                          $childrenByParent,
                          $document,
                          $localeName,
                          $visitedIDs,
                          $depth + 1
                        );

                        $itemElement->appendChild($childrenListElement);
                      }

                      $listElement->appendChild($itemElement);
                    }

                    return $listElement;
                  };

                  $categoriesDocument = new \DOMDocument('1.0', 'UTF-8');
                  $visitedIDs = [];

                  $categoriesListElement = $buildCategoriesList(
                    $rootCategories,
                    $childrenByParent,
                    $categoriesDocument,
                    $localeName,
                    $visitedIDs
                  );

                  $categoriesDocument->appendChild($categoriesListElement);
                  $templateContentBlockVars['BLOCK_CONTENT'] = $categoriesDocument->saveHTML($categoriesListElement);
                }

                if ($contentBlockTypeName === 'cabinet') {
                  $CMSClient = $this->CMSCore->client;
                  $CMSClientIsLogged = $CMSClient->isLogged(1);
                  $cabinetVars = [];

                  if ($CMSClientIsLogged) {
                    $CMSClientUser = $CMSClient->getUser(1);
                    $CMSClientUser->initData(['login', 'metadata']);
                    $CMSClientUserGroup = $CMSClientUser->getGroup();
                    $CMSClientUserGroup->initData(['texts']);

                    $cabinetVars['USER_LOGIN'] = $CMSClientUser->getLogin();
                    $cabinetVars['USER_AVATAR_URL'] = $CMSClientUser->getAvatarURL(64);
                    $cabinetVars['USER_GROUP_LABEL'] = $CMSClientUserGroup->getTitle($localeName);
                  }

                  $templateContentBlockVars['BLOCK_CABINET'] = $CMSClientIsLogged
                    ? ThemeCollector::assemblyFileContent($this, 'templates/contentBlock/cabinet/user.tpl', $cabinetVars)
                    : ThemeCollector::assemblyFileContent($this, 'templates/contentBlock/cabinet/auth.tpl', $cabinetVars);
                  
                  $contentBlockTPLName = 'cabinet';
                }
                
                $contentBlocksAssembled[] = ThemeCollector::assemblyFileContent($this, 'templates/contentBlock/' . $contentBlockTPLName . '.tpl', $templateContentBlockVars);
              }
            }

            $themeSectionContentBlocksName = strtoupper(preg_replace('/(?<!^)([A-Z])/', '_$1', $sectionName));

            $contentBlocksAssembled = implode('', $contentBlocksAssembled);
            $themeVariablesArray['CONTENT_BLOCKS_' . $themeSectionContentBlocksName] = $contentBlocksAssembled;
          }
        }

        $forms = new Forms($this->CMSCore);
        $formsArray = $forms->getAll();

        foreach ($formsArray as $form) {
          $form->initData(['name', 'texts', 'metadata', 'elements']);

          $themeFormNameVariable = strtoupper(str_replace('-', '_', $form->getName()));
          $themeVariablesArray['FORM_' . $themeFormNameVariable] = $form->assembly();
        }

        if ($this->CMSCore->isComponentEnabled('entries')) {
          $entriesSamples = new EntriesSamples($this->CMSCore);
          $entriesSamplesArray = $entriesSamples->getAll();

          foreach ($entriesSamplesArray as $entriesSample) {
            $entriesSample->initData(['name', 'texts', 'metadata']);

            $themeNameCamelCase = function($string): string {
              $parts = explode('-', $string);
              $parts = array_map('ucfirst', $parts);
              return lcfirst(implode('', $parts));
            };

            $themeNameUpperCase = function($string): string {
              $parts = explode('-', $string);
              $parts = array_map('strtoupper', $parts);
              return strtoupper(implode('_', $parts));
            };
            
            $themeSamplePath = 'templates/samples/' . $themeNameCamelCase($entriesSample->getName());

            $entriesAssembled = [];
            $entriesArray = $entriesSample->getEntries(isPublished: true, localeName: $localeName, onlyTranslated: true);
            if (count($entriesArray) > 0) {
              foreach ($entriesArray as $entry) {
                $entry->initData(['name', 'texts', 'metadata', 'categoryID', 'createdUnixTimestamp', 'updatedUnixTimestamp']);
              }
            }

            $entriesSortVariablesMethods = [
              1 => 'getPublishedUnixTimestamp',
              2 => 'getCreatedUnixTimestamp',
              3 => 'getViewsCount',
              4 => 'getCommentsCount',
              5 => 'getRelevancePoints',
            ];

            $entriesSampleSortTypeID = $entriesSample->getSortTypeID();
            
            if (array_key_exists($entriesSampleSortTypeID, $entriesSortVariablesMethods)) {
              $entriesSortVariableMethod = $entriesSortVariablesMethods[$entriesSampleSortTypeID];
              $isReverse = true;

              usort($entriesArray, function($a, $b) use ($entriesSortVariableMethod, $isReverse) {
                  $result = $a->$entriesSortVariableMethod() <=> $b->$entriesSortVariableMethod();
                  return ($isReverse) ? -$result : $result;
              });
            }

            $entriesSampleTemplateContent = ThemeCollector::getTemplateFileContent(
              $this->CMSCore->theme,
              $themeSamplePath . '/item.tpl'
            );

            foreach ($entriesArray as $entry) {
              $templatesAssembled = [];

              $entryCategory = $entry->getCategory();
              $entryAdditionalFieldsData = $entry->getAdditionalFieldsData();
              
              if (count($entryAdditionalFieldsData) > 0) {
                foreach ($entryAdditionalFieldsData as $name => $data) {
                  $nameTransformed = preg_split('/(?=[A-Z])/', $name);
                  $nameTransformed = implode('_', $nameTransformed);
                  $variableName = 'ENTRY_ADDITIONAL_DATA_' . strtoupper($nameTransformed);

                  if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, $variableName)) {
                    ThemeCollector::addTemplateVariable(
                      $templatesAssembled,
                      $variableName,
                      $data
                    );
                  }
                }
              }
              
              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CATEGORY_TITLE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CATEGORY_TITLE',
                  $entryCategory->getTitle($localeName)
                );
              }

              $entryCreatedUnixTimestamp = $entry->getCreatedUnixTimestamp();
              $entryPublishedUnixTimestamp = $entry->getPublishedUnixTimestamp();
              $entryUpdatedUnixTimestamp = $entry->getUpdatedUnixTimestamp();

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP',
                  date('d.m.Y H:i:s', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP',
                  $entryPublishedUnixTimestamp > 0
                    ? date('d.m.Y H:i:s', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP',
                  date('d.m.Y H:i:s', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP_WITHOUT_TIME',
                  date('d.m.Y', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP_WITHOUT_TIME',
                  $entryPublishedUnixTimestamp > 0
                    ? date('d.m.Y', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP_WITHOUT_TIME',
                  date('d.m.Y', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP_WITHOUT_DATE',
                  date('H:i:s', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP_WITHOUT_DATE',
                  $entryPublishedUnixTimestamp > 0
                    ? date('H:i:s', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP_WITHOUT_DATE',
                  date('H:i:s', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601',
                  date('Y-m-dH:i:s', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601',
                  $entryPublishedUnixTimestamp > 0
                    ? date('Y-m-dH:i:s', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601',
                  date('Y-m-dH:i:s', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME',
                  date('Y-m-d', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME',
                  $entryPublishedUnixTimestamp > 0
                    ? date('Y-m-d', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_TIME',
                  date('Y-m-d', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CREATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE',
                  date('H:i:s', $entryCreatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PUBLISHED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE',
                  $entryPublishedUnixTimestamp > 0
                    ? date('H:i:s', $entryPublishedUnixTimestamp)
                    : '-'
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_UPDATED_DATE_TIMESTAMP_ISO_8601_WITHOUT_DATE',
                  date('H:i:s', $entryUpdatedUnixTimestamp)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_ID')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_ID',
                  $entry->getID()
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_NAME')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_NAME',
                  $entry->getName()
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_TITLE')) {
                $value = $entry !== null ? $entry->getTitle($localeName) : '';

                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_TITLE',
                  str_replace(
                    ThemeCollector::DECODED_ENTITIES,
                    ThemeCollector::SAFE_SYMBOLS,
                    htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
                  )
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_DESCRIPTION')) {
                $value = $entry !== null ? $entry->getDescription($localeName) : '';

                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_DESCRIPTION',
                  str_replace(
                    ThemeCollector::DECODED_ENTITIES,
                    ThemeCollector::SAFE_SYMBOLS,
                    htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
                  )
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_URL')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_URL',
                  $entry->getURL()
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PREVIEW_URL')) {
                $themePropertySamplePreviewWidthName = 'ENTRIES_SAMPLE_' . $themeNameUpperCase($entriesSample->getName()) . '_PREVIEW_WIDTH';
                $themePropertySamplePreviewWidthConstant = get_class($this->core) . '::' . $themePropertySamplePreviewWidthName;
                $samplePreviewWidth = defined($themePropertySamplePreviewWidthConstant)
                  ? constant($themePropertySamplePreviewWidthConstant)
                  : -1;

                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PREVIEW_URL',
                  $entry->getPreviewURL($samplePreviewWidth) !== ''
                    ? $entry->getPreviewURL($samplePreviewWidth)
                    : Entry::getPreviewDefaultURL($this->CMSCore, 512)
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_PREVIEW_DIRECTORY_URL')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_PREVIEW_DIRECTORY_URL',
                  $entry->getPreviewDirectoryURL()
                );
              }

              if (ThemeCollector::existsTemplateVariable($entriesSampleTemplateContent, 'ENTRY_CATEGORY_URL')) {
                ThemeCollector::addTemplateVariable(
                  $templatesAssembled,
                  'ENTRY_CATEGORY_URL',
                  $entryCategory->getURL()
                );
              }

              $templatesAssembled = array_merge($templatesAssembled, $themeVariablesArray);

              $entriesAssembled[] = ThemeCollector::assemblyFileContent(
                $this->CMSCore->theme, $themeSamplePath . '/item.tpl',
                $templatesAssembled
              );
            }

            $themeSampleNameVariable = strtoupper(str_replace('-', '_', $entriesSample->getName()));
            $themeVariablesArray['ENTRIES_SAMPLE_' . $themeSampleNameVariable] = ThemeCollector::assemblyFileContent($this->CMSCore->theme, $themeSamplePath . '/wrapper.tpl', [
              'SAMPLE_ENTRIES_LIST' => implode('', $entriesAssembled),
              'SAMPLE_TITLE' => $entriesSample->getTitle($localeName),
              'SAMPLE_DESCRIPTION' => $entriesSample->getDescription($localeName)
            ]);
          }
        }
      }

      $propertiesData = $this->getFilePropertiesData();
      $localeName = $this->CMSCore->locale->getName();

      foreach ($propertiesData as $name => &$property) {
        if (isset($property['value']) && is_array($property['value'])) {
          $property['value'] = $property['value'][$localeName]
            ?? $property['value'][array_key_first($property['value'])]
            ?? '';
        }
      }
      unset($property);

      // Внедрение TPL-шаблонов
      $this->core->assembled = ThemeCollector::assemblyTemplatesIncludes(
        $this,
        $this->core->assembled,
        $themeVariablesArray
      );

      $this->core->assembled = ThemeCollector::assemblyPropertiesValues($this->core->assembled, $propertiesData);

      // Внедрение значений свойств темы
      $this->core->assembled = ThemeCollector::assemblyPropertiesValues($this->core->assembled, $this->getFilePropertiesData());

      // Обработка условных блоков шаблона (до подстановки переменных)
      $this->core->assembled = ThemeCollector::assemblyLogic($this->CMSCore, $this->core->assembled);

      // Внедрение значений глобальных шаблонных переменных
      $this->core->assembled = ThemeCollector::assembly($this->core->assembled, $themeVariablesArray);

      // Сборка локализации по общим данным (глобальные языковые переменные)
      $this->core->assembled = ThemeCollector::assemblyLocale($this->core->assembled, $this->CMSCore->locale);

      if ($this->CMSCore->urlp->getPath(0) !== 'install') {
        $this->core->assembled = ThemeCollector::assemblyLocale($this->core->assembled, $this->locale);
      }

      // Сборка локализации на основе реестра (глобальные языковые переменные) с парсингом MarkDown-разметки
      $this->core->assembled = ThemeCollector::assemblyLocaleMarkdown($this->core->assembled, $this->CMSCore->locale);

      if ($this->CMSCore->urlp->getPath(0) !== 'install') {
        $this->core->assembled = ThemeCollector::assemblyLocaleMarkdown($this->core->assembled, $this->locale);
      }

      // Вычищаем память
      unset($themeVariablesArray);
      unset($entriesAssembled);

      $documentAssembledEncoded = mb_encode_numericentity($this->core->assembled, [0x80, 0x10FFFF, 0, ~0], 'UTF-8');

      libxml_use_internal_errors(true);

      $document = new DOMDocument();
      $document->loadHTML($documentAssembledEncoded);

      $elementHead = $document->getElementsByTagName('head');

      /**
       * Добавление стилей в секцию HEAD
       */
      $headStyles = $this->getStyles();
      if (isset($elementHead[0])) {
        foreach ($headStyles as $elementData) {
          $elementLink = $document->createElement('link');

          if (isset($elementData['rel']) && isset($elementData['href'])) {
            $styleIsCore = false;

            if (!array_key_exists('isExternal', $elementData)) {
              if (array_key_exists('isCore', $elementData)) {
                if ($elementData['isCore'] === true) {
                  $styleIsCore = true;
                  $styleHref = '/core/CSSCore/' . $elementData['href'];
                }
              }

              if (!$styleIsCore) {
                $themeName = $this->getName();
                $themeCategoryName = $this->getCategory();

                $styleHrefIsNotBase = '/themes/' . $themeCategoryName . '/' . $themeName . '/' . $elementData['href'];
                $styleHrefIsBase = '/themes/' . $themeName . '/' . $elementData['href'];
                $styleHref = $themeCategoryName !== 'base' ? $styleHrefIsNotBase : $styleHrefIsBase;
              }
            } else {
              $styleHref = $elementData['href'];
            }

            $elementLink->setAttribute('href', $styleHref);
            $elementLink->setAttribute('rel', $elementData['rel']);

            if (isset($elementData['as'])) {
              $elementLink->setAttribute('as', $elementData['as']);
            }

            if (isset($elementData['onload'])) {
              $elementLink->setAttribute('onload', $elementData['onload']);
            }
          }

          $elementHead[0]->appendChild($elementLink);
        }
      }

      $headScripts = $this->getScripts();
      if (isset($elementHead[0])) {
        foreach ($headScripts as $elementData) {
          $elementScript = $document->createElement('script');
          $scriptIsExternal = isset($elementData['isExternal'])
            ? $elementData['isExternal']
            : false;
          $scriptIsExternal = is_bool($scriptIsExternal)
            ? $scriptIsExternal
            : false;
          
          if (isset($elementData['src'])) {
            if (!$scriptIsExternal) {
              if ($this->getCategory() !== 'base') {
                $scriptURL = !$elementData['isCMSCore'] ? '/themes/' . $this->getCategory() . '/' . $this->getName() . '/' . $elementData['src'] : '/core/JSLibrary/' . $elementData['src'];
              } else {
                $scriptURL = !$elementData['isCMSCore'] ? '/themes/' . $this->getName() . '/' . $elementData['src'] : '/core/JSLibrary/' . $elementData['src'];
              }
            } else {
              $scriptURL = $elementData['src'];
            }
            
            foreach ($elementData as $attributeName => $attributeValue) {
              if (!in_array($attributeName, ['isCMSCore', 'isExternal'])) {
                $attribute = $document->createAttribute($attributeName);
                $attribute->value = $attributeName !== 'src' ? $attributeValue : $scriptURL;
                
                $elementScript->appendChild($attribute);
              }
            }

            $elementHead[0]->appendChild($elementScript);
          }
        }
      }

      if (isset($elementHead[0])) {
        foreach ($this->headLinks as $elementData) {
          $elementLink = $document->createElement('link');
          
          if (isset($elementData['rel']) && isset($elementData['href'])) {
            if (isset($_SERVER['HTTPS']) && ($_SERVER['HTTPS'] === 'on' || $_SERVER['HTTPS'] === 1) || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
              $protocol = 'https';
            }
            else {
              $protocol = 'http';
            }

            $attributeRel = $document->createAttribute('rel');
            $attributeRel->value = $elementData['rel'];

            $attributeHref = $document->createAttribute('href');
            $attributeHref->value = $protocol . '://' . $_SERVER['HTTP_HOST'] . $elementData['href'];
            
            $elementLink->appendChild($attributeRel);
            $elementLink->appendChild($attributeHref);
          }

          $elementHead[0]->appendChild($elementLink);
        }
      }

      // Итоговая сборка шаблона веб-страницы
      return ThemeCollector::assembly($document->saveHTML(), []);
    }

    return 'Template core don\'t have a assembled templates files.';
  }
  
  /**
   * Получить полного пути до ядра шаблона
   *
   * @return string
   */
  private function getCorePath() : string
  {
    return $this->getPath() . '/core.class.php';
  }

  /**
   * Получить временную отметку создания ядра шаблона
   *
   * @return int
   */
  public function getCoreCreatedUnixTimestamp() : int
  {
    $path = $this->getCorePath();
    return filectime($path);
  }
  
  /**
   * Получить класс ядра шаблона
   *
   * @return string
   */
  private function getCoreClass() : string
  {
    $themeName = $this->getName();
    $themeCategory = $this->getCategory();

    $themeCoreNamespaceNotBase = '\\templates\\' . $themeCategory . '\\' . $themeName . '\\Core';
    $themeCoreNamespaceBase = '\\templates\\' . $themeName . '\\Core';

    return $themeCategory !== 'base' ? $themeCoreNamespaceNotBase : $themeCoreNamespaceBase;
  }
  
  /**
   * Получить объект ядра шаблона
   *
   * @param  mixed $themeClass
   * 
   * @return mixed
   */
  public function getCoreObject(string $themeClass) : mixed
  {
    if (class_exists($themeClass)) {
      return new $themeClass($this);
    }

    return null;
  }
  
  /**
   * Проверка наличия файла ядра шаблона
   *
   * @return bool
   */
  public function existsCoreFile() : bool
  {
    $filePath = $this->getCategory() === 'base' ? $this->getPath() . '/core.class.php' : $this->getPath() . '/' . $this->getCategory() . '/core.class.php';
    return file_exists($filePath);
  }

  /**
   * Проверить наличие файла JSON метаданных шаблона
   * 
   * @return bool
   */
  public function existsFileMetadataJSON() : bool
  {
    return file_exists($this->getFileMetadataJSONPath());
  }

  /**
   * Получить путь до файла JSON метаданных шаблона
   * 
   * @return string
   */
  public function getFileMetadataJSONPath() : string
  {
    return $this->getPath() . '/metadata.json';
  }

  /**
   * Получить метаданные шаблона
   * 
   * @return array|null
   */
  public function getMetadata() : array|null
  {
    $filePath = $this->getFileMetadataJSONPath();
    $fileContent = file_get_contents($filePath);

    return json_decode($fileContent, true);
  }

  /**
   * Получить путь до файла README.md шаблона
   * 
   * @return string
   */
  public function getFileReadmeMDPath() : string
  {
    return $this->getPath() . '/README.md';
  }

  /**
   * Получить содержимое файла README.md шаблона
   * 
   * @return string
   */
  public function getContentFileReadmeMD() : string
  {
    return $this->existsFileReadmeMD() ? file_get_contents($this->getFileReadmeMDPath()) : '';
  }

  /**
   * Проверить наличие файла README.md шаблона
   * 
   * @return bool
   */
  public function existsFileReadmeMD() : bool
  {
    return file_exists($this->getFileReadmeMDPath());
  }

  /**
   * Получить абсолютный путь файла со свойствами темы
   * 
   * @return string
   */
  public function getFilePropertiesPath() : string
  {
    return $this->getPath() . '/properties.json';
  }

  /**
   * Получить статус наличия файла со свойствами темы
   * 
   * @return bool
   */
  public function existsFileProperties() : bool
  {
    return file_exists($this->getFilePropertiesPath());
  }

  /**
   * Получить данные свойств темы из файла
   * 
   * @return array
   */
  public function getFilePropertiesData() : array
  {
    $fileData = ($this->existsFileProperties())
      ? file_get_contents($this->getFilePropertiesPath())
      : '{}';
    $dataJSON = json_decode($fileData, true);

    return $dataJSON !== null ? $dataJSON : [];
  }
}