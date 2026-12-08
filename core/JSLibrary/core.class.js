/**
 * CMS «ГИРВАС»
 * 
 * Включена в Реестр российского программного обеспечения Минцифры РФ.
 * Реестровый номер: №25012 от 27.11.2024
 * 
 * @copyright Copyright (c) 2021 - 2027, ИП Шестаков А.Р., «Карельский разработчик».
 *             Все права защищены.
 * @license   https://gitflic.ru/project/garbalo/cms-girvas/LICENSE.md
 * @see       https://gitflic.ru/project/garbalo/cms-girvas Репозиторий продукта
 * @see       https://cms-girvas.ru Сайт продукта
 * @author    Андрей Шестаков <andrey.shestakov@karelian-developer.ru>
 * @support   support@karelian-developer.ru
 */

'use strict';

import {Locale} from './core/locale.class.js';
import {Page} from './core/page.class.js';
import {Client} from './core/client.class.js';
import {Metrics} from './core/metrics.class.js';
import {URLParser} from './urlParser.class.js';
import {Form as StaticForm} from './form.class.js';
import {Interactive} from './interactive.class.js';

export class Core {
  // ¯\_(ツ)_/¯
  static noneSmile = '¯\_(ツ)_/¯';

  /**
   * constructor
   */
  constructor() {
    this.searchParams = new URLParser();
    this.pages = {default: {}, admin: {}, install: {}};
    this.locales = {base: {}, admin: {}, install: {}, nadvoTE: {}};
    this.client = new Client(this);
    this.metrics = new Metrics(this);
    this.debugLevel = 1;
    this.isReady = false;

    this.callbacks = {
      ready: []
    };
  }

  addEventListener(event, callback) {
    if (this.callbacks.hasOwnProperty(event)) {
      this.callbacks[event].push(callback);
    }
  }

  /**
   * Инициализация клиента
   * 
   * @returns
   */
  async initClient() {
    return this.client.checkLogged().then((result) => {
      this.client.isLogged = result;
    });
  }

  /**
   * Инициализация локализаций
   * 
   * @returns
   */
  async initLocales() {
    return fetch('/handler/locales', {
      method: 'GET'
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      this.locales.list = data.outputData.locales;
      return fetch('/handler/locale/base', {method: 'GET'});
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      let cookieMatches = document.cookie.match(new RegExp('(^| )locale=([^;]+)'));
      let URLParamLocale = this.searchParams.getParam('locale');

      if (cookieMatches != null) {
        this.locales.list.forEach(element => {
          if (element.name == cookieMatches[2]) {
            this.locales.base = new Locale(element.name, 'base');
          }
        });
      } else if (URLParamLocale !== null) {
        this.locales.list.forEach(element => {
          if (element.name == URLParamLocale) {
            this.locales.base = new Locale(element.name, 'base');
          }
        });
      } else {
        this.locales.base = new Locale(data.outputData.locale.name, 'base');
      }

      return fetch('/handler/locale/admin', {method: 'GET'});
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      this.locales.admin = new Locale(data.outputData.locale.name, 'admin');

      return fetch('/handler/locale/nadvoTE', {method: 'GET'});
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      this.locales.nadvoTE = new Locale(data.outputData.locale.name, 'nadvoTE');
    }, (rejectionReason) => {
      let interactiveNotification = new Interactive('notification');
      interactiveNotification.target.isPopup = true;
      interactiveNotification.target.setStatusCode(0);
      interactiveNotification.target.setContent(rejectionReason);
      interactiveNotification.target.assembly();

      interactiveNotification.target.show();
    });
  }
  
  /**
   * Инициализация страниц
   * 
   * @returns {Boolean}
   */
  async initPages() {
    let locale;

    return this.client.checkLogged().then((clientIsLogged) => {
      if (this.searchParams.getPathPart(1) === 'entry') this.pages.default.entry = new Page(this, 'default', 'entry');
      if (this.searchParams.getPathPart(1) === 'profile') this.pages.default.profile = new Page(this, 'default', 'profile');
    
      if (this.searchParams.getPathPart(1) === 'admin') {
        if (clientIsLogged) {
          if (this.searchParams.getPathPart(2) === 'analytics') this.pages.admin.analytics = new Page(this, 'admin', 'analytics');
          if (this.searchParams.getPathPart(2) === 'entry') this.pages.admin.entry = new Page(this, 'admin', 'entry');
          if (this.searchParams.getPathPart(2) === 'entries') this.pages.admin.entries = new Page(this, 'admin', 'entries');
          if (this.searchParams.getPathPart(2) === 'entriesCategory') this.pages.admin.entriesCategory = new Page(this, 'admin', 'entriesCategory');
          if (this.searchParams.getPathPart(2) === 'entriesCategories') this.pages.admin.entriesCategories = new Page(this, 'admin', 'entriesCategories');
          if (this.searchParams.getPathPart(2) === 'entriesComments') this.pages.admin.entriesComments = new Page(this, 'admin', 'entriesComments');
          if (this.searchParams.getPathPart(2) === 'entriesSample') this.pages.admin.entriesSample = new Page(this, 'admin', 'entriesSample');
          if (this.searchParams.getPathPart(2) === 'entriesSamples') this.pages.admin.entriesSamples = new Page(this, 'admin', 'entriesSamples');
          if (this.searchParams.getPathPart(2) === 'pages') this.pages.admin.pages = new Page(this, 'admin', 'pages');
          if (this.searchParams.getPathPart(2) === 'page') this.pages.admin.pageStatic = new Page(this, 'admin', 'pageStatic');
          if (this.searchParams.getPathPart(2) === 'media') this.pages.admin.media = new Page(this, 'admin', 'media');
          if (this.searchParams.getPathPart(2) === 'module') this.pages.admin.module = new Page(this, 'admin', 'module');
          if (this.searchParams.getPathPart(2) === 'modules') this.pages.admin.modules = new Page(this, 'admin', 'modules');
          if (this.searchParams.getPathPart(2) === 'settings') this.pages.admin.settings = new Page(this, 'admin', 'settings');
          if (this.searchParams.getPathPart(2) === 'theme') this.pages.admin.theme = new Page(this, 'admin', 'theme');
          if (this.searchParams.getPathPart(2) === 'themes') this.pages.admin.themes = new Page(this, 'admin', 'themes');
          if (this.searchParams.getPathPart(2) === 'user') this.pages.admin.user = new Page(this, 'admin', 'user');
          if (this.searchParams.getPathPart(2) === 'users') this.pages.admin.users = new Page(this, 'admin', 'users');
          if (this.searchParams.getPathPart(2) === 'userGroup') this.pages.admin.usersGroup = new Page(this, 'admin', 'usersGroup');
          if (this.searchParams.getPathPart(2) === 'usersGroups') this.pages.admin.usersGroups = new Page(this, 'admin', 'usersGroups');
          if (this.searchParams.getPathPart(2) === 'usersConsents') this.pages.admin.usersConsents = new Page(this, 'admin', 'usersConsents');
          if (this.searchParams.getPathPart(2) === 'feed') this.pages.admin.feed = new Page(this, 'admin', 'feed');
          if (this.searchParams.getPathPart(2) === 'feeds') this.pages.admin.feeds = new Page(this, 'admin', 'feeds');
          if (this.searchParams.getPathPart(2) === 'form') this.pages.admin.form = new Page(this, 'admin', 'form');
          if (this.searchParams.getPathPart(2) === 'forms') this.pages.admin.forms = new Page(this, 'admin', 'forms');
          if (this.searchParams.getPathPart(2) === 'contentBlock') this.pages.admin.contentBlock = new Page(this, 'admin', 'contentBlock');
          if (this.searchParams.getPathPart(2) === 'contentBlocks') this.pages.admin.contentBlocks = new Page(this, 'admin', 'contentBlocks');
          if (this.searchParams.getPathPart(2) === 'compositePage') this.pages.admin.compositePage = new Page(this, 'admin', 'compositePage');
          if (this.searchParams.getPathPart(2) === 'compositePages') this.pages.admin.compositePages = new Page(this, 'admin', 'compositePages');
        }

        this.pages.admin.global = new Page(this, 'admin', 'global');
      } else {
        this.pages.default.global = new Page(this, 'default', 'global');
      }

      if (this.pages.admin.hasOwnProperty('global')) {
        locale = this.locales.admin;
      }
  
      if (this.pages.default.hasOwnProperty('global')) {
        locale = this.locales.base;
      }
  
      if (this.pages.install.hasOwnProperty('global')) {
        locale = this.locales.install;
      }

      return locale.getData();
    }).then((localeData) => {
      this.localeData = localeData;

      return true;
    });
  }

  /**
   * Инициализация статических форм (встроенные через TPL)
   * 
   * @returns 
   */
  async initStaticForms() {
    let staticFormsArray = [], formsElements = document.querySelectorAll('form');
    let locale;

    if (this.pages.admin.hasOwnProperty('global')) {
      locale = this.locales.admin;
    }

    if (this.pages.default.hasOwnProperty('global')) {
      locale = this.locales.base;
    }

    if (this.pages.install.hasOwnProperty('global')) {
      locale = this.locales.install;
    }

    for (let element of formsElements) {
      if (!element.hasAttribute('data-coreignore')) {
        let staticForm = new StaticForm(element, locale);
        staticForm.initFormElement();

        staticFormsArray.push(staticForm);
      }
    }

    return staticFormsArray;
  }

  /**
   * Получение текущей версии CMS
   * 
   * @returns {String}
   */
  async getCMSVersion() {
    return fetch('/handler/utils/cms-version', {
      method: 'GET'
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      if (data.outputData.hasOwnProperty('result')) {
        return data.outputData.result;
      }

      return Core.noneSmile;
    });
  }

  /**
   * Получение наименования CMS
   * @returns {String}
   */
  async getCMSTitle() {
    return fetch('/handler/utils/cms-title', {
      method: 'GET'
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      if (data.outputData.hasOwnProperty('result')) {
        return data.outputData.result;
      }

      return Core.noneSmile;
    });
  }

  /**
   * Вывести сообщение в консоль
   * 
   * @param {Number} debugLevel
   * @param {String} label 
   * @param {String} string 
   * @param {Boolean} timestamp
   */
  debugLog(debugLevel, label, string, timestamp = false) {
    if (this.debugLevel >= debugLevel) {
      let stringResult = '';
      
      if (typeof(timestamp) == 'boolean') {
        if (timestamp) {
          let currentDate = new Date();
          stringResult += `[${currentDate.toGMTString()}] `;
        }
      }

      if (label != '' && label != null) stringResult += `[${label}] `;

      stringResult += string;

      console.log(stringResult);
    }
  }

  /**
   * Вывести ошибку в консоль
   * 
   * @param {Number} debugLevel 
   * @param {String} label 
   * @param {String} string 
   * @param {Boolean} timestamp
   */
  debugError(debugLevel, label, string, timestamp) {
    if (this.debugLevel >= debugLevel) {
      let stringResult = '';

      if (typeof(timestamp) == 'boolean') {
        if (timestamp) {
          let currentDate = new Date();
          stringResult += `[${currentDate.toGMTString()}] `;
        }
      }

      if (label != '' && label != null) stringResult += `[${label}] `;

      stringResult += string;

      console.error(stringResult);
    }
  }

  /**
   * Вывести примечание в консоль
   * 
   * @param {Number} debugLevel
   * @param {String} label
   * @param {String} string
   * @param {Boolean} timestamp
   */
  debugInfo(debugLevel, label, string, timestamp) {
    if (this.debugLevel >= debugLevel) {
      let stringResult = '';
      
      if (typeof(timestamp) == 'boolean') {
        if (timestamp) {
          let currentDate = new Date();
          stringResult += `[${currentDate.toGMTString()}] `;
        }
      }

      if (label != '' && label != null) stringResult += `[${label}] `;

      stringResult += string;

      console.info(stringResult);
    }
  }

  ready() {
    for (let method of this.callbacks.ready) {
      method();
    }

    window.CMSCore.debugLog(1, 'CMSCore', `Core CMS is ready!`, true);
  }

  async loadIcons(iconsURL) {
    const icons = {};
    const iconNames = ['trash', 'link', 'target', 'delete', 'edit', 'search'];
    
    const promises = iconNames.map(async (name) => {
      try {
        const response = await fetch(`${iconsURL}/${name}.svg`);

        if (!response.ok) {
          throw new Error(`Failed to load ${name}.svg`);
        }

        icons[name] = await response.text();
      } catch (error) {
        console.error(`Error loading icon ${name}:`, error);
        icons[name] = '';
      }
    });
    
    await Promise.all(promises);
    return icons;
  }

  /**
   * Получить настройки CMS через API
   *
   * @param {string[]} keys
   * 
   * @returns {Promise<Object>} 
   */
  async getSettings(keys = []) {
    const keysParam = Array.isArray(keys) && keys.length > 0
      ? '?keys=' + encodeURIComponent(keys.join(','))
      : '';

    return fetch('/handler/settings' + keysParam, {
      method: 'GET',
      credentials: 'same-origin'
    }).then((response) => {
      return (response.ok) ? response.json() : Promise.reject(response);
    }).then((data) => {
      if (data.statusCode === 1 && data.outputData && data.outputData.settings) {
        return data.outputData.settings;
      }
      return {};
    }).catch((error) => {
      if (window.CMSCore && window.CMSCore.debugError) {
        window.CMSCore.debugError(1, 'CMSCore', 'Failed to fetch settings: ' + error);
      }
      return {};
    });
  }
}

window.CMSCore = new Core();

// Инициализация клиентского ядра CMS
document.addEventListener('DOMContentLoaded', async () => {
  await window.CMSCore.initClient().then(() => {
    window.CMSCore.debugLog(1, 'CMSCore', 'Client initied!', true);
    return window.CMSCore.initLocales();
  }).then(() => {
    window.CMSCore.debugLog(1, 'CMSCore', 'Locales initied!', true);
    return window.CMSCore.initPages();
  }).then(() => {
    window.CMSCore.debugLog(1, 'CMSCore', 'Pages initied!', true);
    return window.CMSCore.initStaticForms();
  }).then(() => {
    window.CMSCore.debugLog(1, 'CMSCore', 'Static forms initied!', true);
    return window.CMSCore.getCMSVersion();
  }).then((version) => {
    window.CMSCore.debugLog(1, 'CMSCore', `Core CMS initied! Current version: ${version}`, true);
  }).then(() => {
    window.CMSCore.ready();
  });
});