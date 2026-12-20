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

namespace themes\base\default;

use \core\PHPLibrary\CompositePage as CompositePage;
use \core\PHPLibrary\CompositePages as CompositePages;
use \core\PHPLibrary\SystemCore\Locale as CMSLocale;
use \core\PHPLibrary\Theme as Theme;
use \core\PHPLibrary\ThemeInterface as ThemeInterface;
use \core\PHPLibrary\Theme\Collector as ThemeCollector;
use \core\PHPLibrary\Theme\InterfaceCore as ThemeInterfaceCore;
use \DOMDocument as DOMDocument;
use \DOMImplementation as DOMImplementation;

#[\AllowDynamicProperties]
final class Core implements ThemeInterfaceCore
{
  private CMSLocale $locale;
  private string $primaryColor = '#EAEAEA';
  public string $assembled = '';
  public ?DOMDocument $source = null;

  const ENTRIES_SAMPLE_LAST_NEWS_PREVIEW_WIDTH = 1024;
  const ENTRIES_SAMPLE_INDEX_NEWS_PREVIEW_WIDTH = 1024;
  
  /**
   * __construct
   *
   * @param ThemeInterface $theme
   * 
   * @return void
   */
  public function __construct(
    private ThemeInterface $theme
  ) {}

  /**
   * Получение начального цвета темы
   * 
   * @return string
   */
  public function getPrimaryColor() : string
  {
    return $this->primaryColor;
  }

  /**
   * Получить основной объект темы
   * 
   * @return ThemeInterface
   */
  public function getThemeFrame() : ThemeInterface
  {
    return $this->theme;
  }

  /**
   * Получить metadata текущей сборной страницы (если мы на ней)
   *
   * @return array
   */
  private function getCurrentCompositePageMetadata() : array
  {
    $urlp = $this->theme->CMSCore->urlp;
    $pageName = $urlp->getPath(1);

    $isComposite = ($urlp->getPath(0) === 'composite');
    $isHomeComposite = ($urlp->getPath(0) === null && $urlp->getPath(1) === null);

    if (!$isComposite && !$isHomeComposite) {
      return [];
    }

    if ($isComposite && $pageName !== null) {
      $name = urldecode($pageName);
    } else {
      $homePage = CompositePages::getHomePage($this->theme->CMSCore);
      if ($homePage === null) {
        return [];
      }
      $homePage->initData(['metadata']);
      return json_decode($homePage->metadata ?? '{}', true) ?: [];
    }

    if (!CompositePage::existsByName($this->theme->CMSCore, $name)) {
      return [];
    }

    $page = CompositePage::getByName($this->theme->CMSCore, $name);
    $page->initData(['metadata']);

    return json_decode($page->metadata ?? '{}', true) ?: [];
  }

  /**
   * Получить путь до кастомного шаблона для сборной страницы
   *
   * @param string $defaultTemplate  Дефолтный путь (например, 'templates/header.tpl')
   * @param string $metadataKey      Ключ в metadata (например, 'headerTemplate')
   * @param array  $metadata         Metadata страницы
   *
   * @return string
   */
  private function resolveCompositeTemplate(string $defaultTemplate, string $metadataKey, array $metadata) : string
  {
    if (empty($metadata[$metadataKey])) {
      return $defaultTemplate;
    }

    $custom = 'templates/' . ltrim($metadata[$metadataKey], '/');
    $customAbsolute = CMS_ROOT_DIRECTORY . '/' . $this->theme->getURL() . '/' . $custom;

    if (file_exists($customAbsolute)) {
      return $custom;
    }

    return $defaultTemplate;
  }

  /**
   * Сборка стартовой страницы
   * 
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyPageIndex(array $themeVars = []) : string
  {
    return ThemeCollector::assemblyFileContent($this->theme, 'templates/page/index.tpl', [
      'PAGE_NAME' => 'index',
      'ENTRIES_LIST' => ''
    ]);
  }
  
  /**
   * Сборка заглушки сайта
   *
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyPlug(array $themeVars = []) : string
  {
    return ThemeCollector::assemblyFileContent($this->theme, 'templates/plug.tpl', $themeVars);
  }
  
  /**
   * Сборка шапки сайта
   *
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyHeader(array $themeVars = []) : string
  {
    $metadata = $this->getCurrentCompositePageMetadata();
    $template = $this->resolveCompositeTemplate('templates/header.tpl', 'headerTemplate', $metadata);

    return ThemeCollector::assemblyFileContent($this->theme, $template, $themeVars);
  }
  
  /**
   * Сборка главной секции сайта
   *
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyMain(array $themeVars = []) : string
  {
    $this->theme->CMSCore->initPage($this->theme->CMSCore->urlp->getPathString());
    $sitePage = $this->theme->CMSCore->getInitedPage();
    $sitePage->assembly();

    $themeVars['SITE_PAGE'] = ThemeCollector::assembly($sitePage->assembled, []);

    $metadata = $this->getCurrentCompositePageMetadata();
    $template = $this->resolveCompositeTemplate('templates/main.tpl', 'mainTemplate', $metadata);

    return ThemeCollector::assemblyFileContent($this->theme, $template, $themeVars);
  }
  
  /**
   * Сборка подвала сайта
   *
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyFooter(array $themeVars = []) : string
  {
    $metadata = $this->getCurrentCompositePageMetadata();
    $template = $this->resolveCompositeTemplate('templates/footer.tpl', 'footerTemplate', $metadata);

    return ThemeCollector::assemblyFileContent($this->theme, $template, $themeVars);
  }
  
  /**
   * Сборка основной части документа
   *
   * @param  mixed $themeVars Массив с переменами темы и их значениями
   * 
   * @return string
   */
  public function assemblyDocument(array $themeVars = []) : string
  {
    $themeURL = $this->theme->getURL();
    $themeLocale = $this->theme->locale;
    $themeLocaleName = $themeLocale->getName();

    $documentLang = mb_substr($themeLocaleName, 0, 2);
    $documentLang = strtolower($documentLang);

    $document = new DOMDocument('1.0', 'UTF-8');
    $implementation = new DOMImplementation();
    $documentType = $implementation->createDocumentType('html');
    $document->appendChild($documentType);

    $HTMLElement = $document->createElement('html');
    $HTMLElement->setAttribute('lang', $documentLang);

    $headElement = $document->createElement('head');

    $titleElement = $document->createElement('title', '{SITE_TITLE}');
    $headElement->appendChild($titleElement);

    $metaCharsetElement = $document->createElement('meta');
    $metaCharsetElement->setAttribute('charset', '{SITE_CHARSET}');
    $headElement->appendChild($metaCharsetElement);

    $metaHTTPEquivElement = $document->createElement('meta');
    $metaHTTPEquivElement->setAttribute('http-equiv', 'X-UA-Compatible');
    $metaHTTPEquivElement->setAttribute('content', 'IE=edge');
    $headElement->appendChild($metaHTTPEquivElement);

    $metaViewportElement = $document->createElement('meta');
    $metaViewportElement->setAttribute('name', 'viewport');
    $metaViewportElement->setAttribute('content', 'width=device-width, initial-scale=1.0');
    $headElement->appendChild($metaViewportElement);

    $metaDescriptionElement = $document->createElement('meta');
    $metaDescriptionElement->setAttribute('name', 'description');
    $metaDescriptionElement->setAttribute('content', '{SITE_DESCRIPTION}');
    $headElement->appendChild($metaDescriptionElement);

    $metaKeywordsElement = $document->createElement('meta');
    $metaKeywordsElement->setAttribute('name', 'keywords');
    $metaKeywordsElement->setAttribute('content', '{SITE_KEYWORDS}');
    $headElement->appendChild($metaKeywordsElement);

    foreach ([256, 192, 180, 167, 152, 128, 120, 96, 64, 48, 32, 16] as $faviconWidth) {
      $linkFaviconElement = $document->createElement('link');
      $faviconSizesLabel = $faviconWidth . 'x' . $faviconWidth;

      if (in_array($faviconWidth, [192, 180, 167, 152, 120])) {
        $linkFaviconElement->setAttribute('rel', 'apple-touch-icon');
        $linkFaviconElement->setAttribute('href', '/' . $themeURL . '/favicons/apple-touch-icon-' . $faviconSizesLabel . '.png');
      }

      if (in_array($faviconWidth, [512, 256, 128, 96, 64, 48, 32, 16])) {
        $linkFaviconElement->setAttribute('rel', 'icon');
        $linkFaviconElement->setAttribute('type', 'image/png');
        $linkFaviconElement->setAttribute('href', '/' . $themeURL . '/favicons/favicon-' . $faviconSizesLabel . '.png');
      }

      $linkFaviconElement->setAttribute('sizes', $faviconSizesLabel);
      $headElement->appendChild($linkFaviconElement);
    }

    $linkManifestElement = $document->createElement('link');
    $linkManifestElement->setAttribute('rel', 'manifest');
    $linkManifestElement->setAttribute('href', '/manifest');
    $headElement->appendChild($linkManifestElement);

    $bodyElement = $document->createElement('body', '{SITE_HEADER}{SITE_MAIN}{SITE_FOOTER}');

    $HTMLElement->appendChild($headElement);
    $HTMLElement->appendChild($bodyElement);
    $document->appendChild($HTMLElement);

    return $document->saveHTML();
  }
  
  /**
   * Итоговая сборка шаблона
   *
   * @return void
   */
  public function assembly() : void
  {
    $CMSTheme = $this->theme;
    $CMSConfigurator = $CMSTheme->CMSCore->configurator;
    $CMSThemeProperties = $CMSTheme->getFilePropertiesData();
    $CMSThemeColorScheme = isset($CMSThemeProperties['COLOR_SCHEME'])
      ? $CMSThemeProperties['COLOR_SCHEME']['value']
      : 'default';

    if (!file_exists($CMSTheme->getPath() . '/styles/colors/' . $CMSThemeColorScheme . '.css')) {
      $CMSThemeColorScheme = 'default';
    }

    $CMSTheme->addStyle(['href' => 'styles/colors/' . $CMSThemeColorScheme . '.css', 'rel' => 'stylesheet']);
    $CMSTheme->addStyle(['href' => 'styles/common.css', 'rel' => 'stylesheet']);

    $localeData = $CMSTheme->locale->getData();

    $clientIsLogged = $CMSTheme->CMSCore->client !== null
      ? $CMSTheme->CMSCore->client->isLogged(1)
      : false;
    $user = $clientIsLogged ? $CMSTheme->CMSCore->client->getUser(1) : null;
    
    if ($user !== null) {
      $user->initData(['metadata']);
    }

    $userGroupID = $user !== null ? $user->getGroupID() : 0;
    $CMSConfigEngineeringWorksStatus = $CMSConfigurator->getDatabaseEntryValue('base_engineering_works_status');

    if ($CMSConfigEngineeringWorksStatus === 'off' || $userGroupID === 1) {
      $CMSTheme->addScript(['src' => 'common.js'], true);
      $CMSTheme->addScript(['src' => 'core.class.js', 'type' => 'module'], true);
      $CMSTheme->addScript(['src' => 'core.class.js', 'type' => 'module']);

      foreach ($CMSTheme->CMSCore->deferredScripts as $data) {
        $CMSTheme->addExternalScript($data);
      }

      $profileLink = $clientIsLogged
        ? $this->assemblyProfileLink($localeData)
        : $this->assemblyLoginLink($localeData);
      $registrationLink = !$clientIsLogged
        ? $this->assemblyRegistrationLink($localeData)
        : '';
      $exitLink = $clientIsLogged
        ? $this->assemblyExitLink($localeData)
        : '';

      $metadata = $this->getCurrentCompositePageMetadata();

      // Если задан documentTemplate — используем его вместо assemblyDocument()
      $documentTemplate = 'templates/html.tpl'; // или другой дефолт

      if (!empty($metadata['documentTemplate'])) {
        $customDocument = 'templates/' . ltrim($metadata['documentTemplate'], '/');
        $customDocumentAbsolute = CMS_ROOT_DIRECTORY . '/' . $this->theme->getURL() . '/' . $customDocument;

        if (file_exists($customDocumentAbsolute)) {
          $documentTemplate = $customDocument;
        }
      }

      /** @var string $this->assembled Итоговый шаблон в виде строки */
      $documentContent = ThemeCollector::assemblyFileContent($this->theme, $documentTemplate, [
        'SITE_HEADER' => $this->assemblyHeader(
          [
            'NAVIGATION_PROFILE_LINK' => $profileLink,
            'NAVIGATION_REGISTRATION_LINK' => $registrationLink,
            'NAVIGATION_EXIT_LINK' => $exitLink
          ]
        ),
        'SITE_MAIN' => $this->assemblyMain(),
        'SITE_FOOTER' => $this->assemblyFooter()
      ]);

      $this->assembled = $documentContent;
    } else {
      $CMSConfigEngineeringWorksText = $CMSConfigurator->getDatabaseEntryValue('base_engineering_works_text');

      $this->assembled = ThemeCollector::assembly(
        $this->assemblyDocument(),
        [
          'SITE_HEADER' => '',
          'SITE_MAIN' => ThemeCollector::assembly(
            $this->assemblyPlug(),
            [
              'SITE_CLOSED_REASON' => $CMSConfigEngineeringWorksText
            ]
          ),
          'SITE_FOOTER' => ''
        ]
      );
    }
  }

  /**
   * Сборка ссылки "Профиль"
   * 
   * @param array $localeData
   * 
   * @return string
   */
  private function assemblyProfileLink(array $localeData = []) : string
  {
    $document = new DOMDocument('1.0');

    $documentFragment = $document->createDocumentFragment();

    $liElement = $document->createElement('li');
    $liElement->setAttribute('class', 'header__nav-item');

    $linkElement = $document->createElement('a');
    $linkElement->setAttribute('class', 'header__nav-link nav-link');
    $linkElement->setAttribute('href', '/profile');

    $linkLabelElement = $document->createElement('span', $localeData['DEFAULT_TEXT_PROFILE']);
    $linkLabelElement->setAttribute('class', 'header__nav-span nav-span');

    $linkElement->appendChild($linkLabelElement);
    $liElement->appendChild($linkElement);
    $documentFragment->appendChild($liElement);
    $document->appendChild($documentFragment);

    return $document->saveHTML();
  }

  /**
   * Сборка ссылки "Войти"
   * 
   * @param array $localeData
   * 
   * @return string
   */
  private function assemblyLoginLink(array $localeData = []) : string
  {
    $document = new DOMDocument('1.0');

    $documentFragment = $document->createDocumentFragment();

    $liElement = $document->createElement('li');
    $liElement->setAttribute('class', 'header__nav-item');

    $linkElement = $document->createElement('a');
    $linkElement->setAttribute('id', 'SYSTEM_GE_IMC_00000001');
    $linkElement->setAttribute('class', 'header__nav-link nav-link');
    $linkElement->setAttribute('href', '#');

    $linkLabelElement = $document->createElement('span', $localeData['DEFAULT_TEXT_LOGIN']);
    $linkLabelElement->setAttribute('class', 'header__nav-span nav-span');

    $linkElement->appendChild($linkLabelElement);
    $liElement->appendChild($linkElement);
    $documentFragment->appendChild($liElement);
    $document->appendChild($documentFragment);

    return $document->saveHTML();
  }

  /**
   * Сборка ссылки "Регистрация"
   * 
   * @param array $localeData
   * 
   * @return string
   */
  private function assemblyRegistrationLink(array $localeData = []) : string
  {
    $document = new DOMDocument('1.0');

    $documentFragment = $document->createDocumentFragment();

    $liElement = $document->createElement('li');
    $liElement->setAttribute('class', 'header__nav-item');

    $linkElement = $document->createElement('a');
    $linkElement->setAttribute('class', 'header__nav-link nav-link');
    $linkElement->setAttribute('href', '/registration');

    $linkLabelElement = $document->createElement('span', $localeData['DEFAULT_TEXT_REGISTRATION']);
    $linkLabelElement->setAttribute('class', 'header__nav-span nav-span');

    $linkElement->appendChild($linkLabelElement);
    $liElement->appendChild($linkElement);
    $documentFragment->appendChild($liElement);
    $document->appendChild($documentFragment);

    return $document->saveHTML();
  }

  /**
   * Сборка ссылки "Выход"
   * 
   * @param array $localeData
   * 
   * @return string
   */
  private function assemblyExitLink(array $localeData = []) : string
  {
    $document = new DOMDocument('1.0');

    $documentFragment = $document->createDocumentFragment();

    $liElement = $document->createElement('li');
    $liElement->setAttribute('class', 'header__nav-item');

    $linkElement = $document->createElement('a');
    $linkElement->setAttribute('role', 'profileNavigationExit');
    $linkElement->setAttribute('class', 'header__nav-link nav-link');
    $linkElement->setAttribute('href', '#');

    $linkLabelElement = $document->createElement('span', $localeData['DEFAULT_TEXT_EXIT']);
    $linkLabelElement->setAttribute('class', 'header__nav-span nav-span');

    $linkElement->appendChild($linkLabelElement);
    $liElement->appendChild($linkElement);
    $documentFragment->appendChild($liElement);
    $document->appendChild($documentFragment);

    return $document->saveHTML();
  }

  /**
   * Сборка блока боковой колонки
   *
   * @param string $name
   * @param array $themeVars
   * 
   * @return string
   */
  public function assemblySidebarBlock(string $name, array $themeVars = []) : string {
    return ThemeCollector::assemblyFileContent($this->theme, 'templates/page/sidebar/block/' . $name . '.tpl', $themeVars);
  }
}