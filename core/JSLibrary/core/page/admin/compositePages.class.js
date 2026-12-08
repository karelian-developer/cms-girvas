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

import {Interactive} from "../../../interactive.class.js";

export class PageCompositePages {
  constructor(page, params = {}) {
    this.page = page;
    this.localeData = null;
    this.searchInput = null;
  }

  init() {
    this.page.core.locales.admin.getData().then((localeData) => {
      this.localeData = localeData;

      const pageElement = document.querySelector('[data-element="composite-pages-page"]');
      const container = document.querySelector('#E8548530785');

      if (container === null) return;

      const currentSort = pageElement?.getAttribute('data-sort-value') || 'by_createdtimestamp_decrease';
      const currentSearch = pageElement?.getAttribute('data-search-value') || '';

      // ----- 1. Сортировка -----
      const sortChoices = new Interactive('choices');
      sortChoices.target.setWidth('280px');
      sortChoices.target.addItem(localeData.SORT_BY_CREATEDTIMESTAMP_INCREASE, 'by_createdtimestamp_increase');
      sortChoices.target.addItem(localeData.SORT_BY_CREATEDTIMESTAMP_DECREASE, 'by_createdtimestamp_decrease');
      sortChoices.target.addItem(localeData.SORT_BY_UPDATEDTIMESTAMP_INCREASE, 'by_updatedtimestamp_increase');
      sortChoices.target.addItem(localeData.SORT_BY_UPDATEDTIMESTAMP_DECREASE, 'by_updatedtimestamp_decrease');
      sortChoices.target.addItem(localeData.SORT_BY_ALPHABET_INCREASE,        'by_alphabet_increase');
      sortChoices.target.addItem(localeData.SORT_BY_ALPHABET_DECREASE,        'by_alphabet_decrease');

      const sortIndexMap = {
        'by_createdtimestamp_increase': 0,
        'by_createdtimestamp_decrease': 1,
        'by_updatedtimestamp_increase': 2,
        'by_updatedtimestamp_decrease': 3,
        'by_alphabet_increase':         4,
        'by_alphabet_decrease':         5,
      };
      sortChoices.target.setItemSelectedIndex(sortIndexMap[currentSort] ?? 1);
      sortChoices.assembly();

      sortChoices.target.elementSelect.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortChoices.target.getValue());
        url.searchParams.delete('pageNumber');
        window.location.href = url.toString();
      });

      // ----- 2. Поле поиска -----
      const searchInput = new Interactive('input');
      searchInput.target.setType('search');
      searchInput.target.setPlaceholder(
        localeData.PAGE_COMPOSITE_PAGES_SEARCH_PLACEHOLDER || 'Поиск по названию и содержимому'
      );
      searchInput.target.setValue(currentSearch);
      searchInput.assembly();
      this.searchInput = searchInput;

      const searchInputElement = searchInput.target.element.querySelector('input');
      if (searchInputElement !== null) {
        searchInputElement.addEventListener('keydown', (event) => {
          if (event.key === 'Enter') {
            event.preventDefault();
            this.applySearch();
          }
        });
      }

      // ----- 3. Кнопка поиска -----
      const searchButton = new Interactive('button');
      searchButton.target.setLabel(localeData.BUTTON_SEARCH_LABEL || 'Найти');
      searchButton.target.setStyle('default');
      searchButton.target.setCallback((event) => {
        event.preventDefault();
        this.applySearch();
      });
      searchButton.assembly();

      // ----- 4. Кнопка «Новая сборная страница» -----
      const createButton = new Interactive('button');
      createButton.target.setLabel(localeData.BUTTON_NEW_COMPOSITE_PAGE_LABEL);
      createButton.target.setCallback((event) => {
        event.preventDefault();
        window.location.href = './composite-page';
      });
      createButton.assembly();

      // ----- Сборка панели: сортировка → поиск → найти → новая страница -----
      container.append(sortChoices.target.element);
      container.append(searchInput.target.element);
      container.append(searchButton.target.element);
      container.append(createButton.target.element);

      // ----- Сохранение value/sort в ссылках пагинации -----
      const paginationLinks = document.querySelectorAll('.page__pagination a');
      paginationLinks.forEach((link) => {
        const href = link.getAttribute('href');
        if (!href) return;

        const url = new URL(href, window.location.origin);
        if (currentSearch !== '') {
          url.searchParams.set('value', currentSearch);
        }
        url.searchParams.set('sort', currentSort);
        link.setAttribute('href', url.pathname + url.search);
      });

      // ----- Удаление сборной страницы -----
      const tableItems = document.querySelectorAll('[data-element="composite-page"]');
      for (const tableItem of tableItems) {
        const compositePageID = tableItem.getAttribute('data-id');
        const panelElement = tableItem.querySelector('[data-element="panel"]');
        if (panelElement === null) continue;

        const panelEventElements = panelElement.querySelectorAll('[data-event]');
        for (const eventElement of panelEventElements) {
          eventElement.addEventListener('click', (event) => {
            event.preventDefault();

            if (eventElement.getAttribute('data-event') === 'remove') {
              const interactiveModal = new Interactive('modal', {
                title: localeData.MODAL_COMPOSITE_PAGE_DELETE_TITLE,
                content: localeData.MODAL_COMPOSITE_PAGE_DELETE_DESCRIPTION
              });

              interactiveModal.target.addButton(localeData.BUTTON_DELETE_LABEL, () => {
                const formData = new FormData();
                formData.append('compositePage_id', compositePageID);

                const request = new Interactive('request', {
                  method: 'DELETE',
                  url: '/handler/compositePage/' + compositePageID + '?localeMessage=' + window.CMSCore.locales.admin.name
                });

                request.target.data = formData;
                request.target.send().then((data) => {
                  if (data.statusCode === 1) {
                    window.location.href = '/admin/composite-pages';
                  }
                });
              });

              interactiveModal.target.addButton(localeData.BUTTON_CANCEL_LABEL, () => {
                interactiveModal.target.close();
              });

              interactiveModal.assembly();
              document.body.appendChild(interactiveModal.target.element);
              interactiveModal.target.show();
            }
          });
        }
      }
    }, (rejectionReason) => {
      this.page.showPopupNotification(rejectionReason, 0);
    });
  }

  /**
   * Применить поиск: перейти на тот же раздел с ?value=...&sort=...
   */
  applySearch() {
    if (this.searchInput === null) return;

    const value = (this.searchInput.target.getValue() || '').trim();
    const currentSort = document.querySelector('[data-element="composite-pages-page"]')
      ?.getAttribute('data-sort-value') || 'by_createdtimestamp_decrease';

    const url = new URL(window.location.href);
    if (value === '') {
      url.searchParams.delete('value');
    } else {
      url.searchParams.set('value', value);
    }
    url.searchParams.set('sort', currentSort);
    url.searchParams.delete('pageNumber');

    window.location.href = url.toString();
  }
}