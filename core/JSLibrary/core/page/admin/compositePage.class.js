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
import {URLParser} from "../../../urlParser.class.js";
import {Utils} from "../../../utils.class.js";

export class PageCompositePage {
  constructor(page, params = {}) {
    this.buttons = {
      save: null,
      delete: null,
      publish: null,
      unpublish: null,
      viewOnSite: null,
      addBlock: null,
    };
    this.page = page;
    this.statusCode = this.page.getPageStatusCode();

    /** @type {URLParser} */
    this.searchParams = new URLParser();

    /** @type {number|null} */
    this.compositePageID = this.searchParams.getPathPart(3) !== null
      ? parseInt(this.searchParams.getPathPart(3), 10)
      : null;

    /** @type {Map<number, Object>} */
    this.blocks = new Map();

    /** @type {string} */
    this.currentLocaleName = null;

    /** @type {HTMLSelectElement|null} */
    this.localeSelectElement = null;
  }

  /**
   * Инициализация
   */
  init() {
    const elementForm = document.querySelector('[data-element="main-form"]');

    this.page.core.locales.admin.getData().then((localeData) => {
      const nameInputElement = document.querySelector('[data-element="input-name"]');
      const titleInputElement = document.querySelector('[data-element="input-title"]');
      const SEOTitleInputElement = document.querySelector('[data-element="input-seo-title"]');
      const SEODescriptionTextareaElement = document.querySelector('[data-element="input-seo-description"]');
      const keywordsInputElement = document.querySelector('[data-element="input-keywords"]');

      const interactiveLocaleChoices = new Interactive('choices');

      this.page.core.locales.list.forEach((locale, localeIndex) => {
        const localeIconImageElement = document.createElement('img');
        localeIconImageElement.setAttribute('src', locale.iconURL);
        localeIconImageElement.setAttribute('alt', locale.title);

        const localeLabelElement = document.createElement('span');
        localeLabelElement.innerText = locale.title;

        const localeTemplate = document.createElement('template');
        localeTemplate.innerHTML += localeIconImageElement.outerHTML;
        localeTemplate.innerHTML += localeLabelElement.outerHTML;

        interactiveLocaleChoices.target.addItem(localeTemplate.innerHTML, locale.name);

        if (locale.name === this.page.core.locales.admin.name) {
          interactiveLocaleChoices.target.setItemSelectedIndex(localeIndex);
          this.currentLocaleName = locale.name;
        }
      });

      interactiveLocaleChoices.assembly();

      const interactiveHeaderContainerElement = document.querySelector('[data-element="header-interactive"]');
      interactiveHeaderContainerElement.append(interactiveLocaleChoices.target.element);

      this.localeSelectElement = interactiveLocaleChoices.target.element.querySelector('select');

      /**
       * Применить локаль к полям формы страницы
       */
      const applyLocaleToInputs = (locale) => {
        if (titleInputElement !== null) {
          titleInputElement.setAttribute('name', 'compositePage_title_' + locale.iso639_2);
        }
        if (SEOTitleInputElement !== null) {
          SEOTitleInputElement.setAttribute('name', 'compositePage_seo_title_' + locale.iso639_2);
        }
        if (SEODescriptionTextareaElement !== null) {
          SEODescriptionTextareaElement.setAttribute('name', 'compositePage_seo_description_' + locale.iso639_2);
        }
        if (keywordsInputElement !== null) {
          keywordsInputElement.setAttribute('name', 'compositePage_keywords_' + locale.iso639_2);
        }
      };

      this.localeSelectElement.addEventListener('change', (event) => {
        const selectedLocale = this.page.core.locales.list.find((locale) => locale.name === event.target.value);
        if (!selectedLocale) {
          return;
        }

        this.currentLocaleName = selectedLocale.name;
        applyLocaleToInputs(selectedLocale);

        if (this.compositePageID !== null && this.statusCode !== 404) {
          this.loadCompositePageLocale(selectedLocale.name).then((data) => {
            if (titleInputElement !== null) {
              titleInputElement.value = data.title ?? '';
            }
            if (SEOTitleInputElement !== null) {
              SEOTitleInputElement.value = data.SEOTitle ?? '';
            }
            if (SEODescriptionTextareaElement !== null) {
              SEODescriptionTextareaElement.value = data.SEODescription ?? '';
            }
            if (keywordsInputElement !== null) {
              keywordsInputElement.value = (data.keywords ?? []).join(', ');
            }
          });
        }

        this.refreshBlockFormsLocale(selectedLocale);
      });

      const defaultLocale = this.page.core.locales.list.find((locale) => locale.name === this.currentLocaleName);
      if (defaultLocale) {
        applyLocaleToInputs(defaultLocale);
      }

      this.initNameInputTransliteration(nameInputElement);

      this.initButtons(localeData, elementForm);
      this.initBlocksManagement(localeData);
      this.initDragAndDrop();
      this.initBlockDrags();

      if (this.compositePageID !== null && this.statusCode !== 404) {
        this.loadCompositePage();
      } else {
        this.toggleActionButtonsVisibility(false);
      }
    });
  }

  /**
   * Навесить dragstart/dragend на все существующие ручки блоков
   */
  initBlockDrags() {
    document.querySelectorAll('.composite-page__block').forEach((blockElement) => {
      const handle = blockElement.querySelector('.composite-page__block-drag-handle');
      if (handle === null) return;
      if (handle._dragInitialized) return;  // защита от повторного навешивания

      handle._dragInitialized = true;
      handle.setAttribute('draggable', 'true');

      handle.addEventListener('dragstart', (event) => {
        this.draggedElement = blockElement;

        // 1. Создаем плейсхолдер (он займет место в потоке)
        this._placeholder = document.createElement('div');
        this._placeholder.className = 'composite-page__placeholder';
        
        // Копируем высоту и отступы от блока
        const rect = blockElement.getBoundingClientRect();
        this._placeholder.style.height = rect.height + 'px';
        this._placeholder.style.marginTop = window.getComputedStyle(blockElement).marginTop;
        this._placeholder.style.marginBottom = window.getComputedStyle(blockElement).marginBottom;
        
        // Стили плейсхолдера
        this._placeholder.style.border = '2px dashed var(--color-brand-primary, #007bff)';
        this._placeholder.style.borderRadius = '8px';
        this._placeholder.style.backgroundColor = 'rgba(0,0,0,0.05)';
        this._placeholder.style.pointerEvents = 'none';
        this._placeholder.style.boxSizing = 'border-box';

        // 2. Вставляем плейсхолдер на место блока
        blockElement.parentNode.insertBefore(this._placeholder, blockElement);

        // 3. "Вырываем" сам блок из потока, чтобы он не занимал места и не двигал соседей
        // Мы делаем его absolute, но он остается в DOM, поэтому drag не сломается
        blockElement.style.position = 'absolute';
        blockElement.style.width = rect.width + 'px';
        blockElement.style.opacity = '0.4';
        blockElement.style.zIndex = '1000';
        // Смещаем его далеко за экран, чтобы он не перекрывал плейсхолдер
        blockElement.style.top = '-9999px'; 
        blockElement.style.left = '-9999px';

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', blockElement.dataset.blockId);
      });

      handle.addEventListener('dragend', () => {
        this.finishDrag();
      });
    });
  }

  /**
   * Транслитерация name
   */
  initNameInputTransliteration(nameInputElement) {
    if (nameInputElement === null) {
      return;
    }

    nameInputElement.addEventListener('input', (event) => {
      const oldValue = event.target.value;
      const cursorPos = event.target.selectionStart;

      const utils = new Utils();
      const uString = utils.createString(oldValue);
      uString.source = uString.translitToEN(true);
      uString.source = uString.source.toLowerCase();
      uString.source = uString.source.replace(/[^a-z0-9\-]/g, '');

      const newValue = uString.source;

      if (oldValue === newValue) {
        return;
      }

      if (Math.abs(newValue.length - oldValue.length) > 1) {
        event.target.value = newValue;
        event.target.setSelectionRange(newValue.length, newValue.length);
        return;
      }

      let removedBefore = 0;
      for (let i = 0; i < cursorPos; i++) {
        if (!/[a-z0-9\-]/.test(oldValue[i].toLowerCase())) {
          removedBefore++;
        }
      }

      event.target.value = newValue;

      let newCursorPos = cursorPos - removedBefore;
      if (newValue.length >= oldValue.length) {
        newCursorPos++;
      }
      if (newCursorPos < 0) newCursorPos = 0;
      if (newCursorPos > newValue.length) newCursorPos = newValue.length;

      event.target.setSelectionRange(newCursorPos, newCursorPos);
    });
  }

  /**
   * Загрузить данные сборной страницы (по текущей выбранной локали)
   */
  loadCompositePage() {
    return fetch(
      '/handler/compositePage/' + this.compositePageID + '?localeMessage=' + this.page.core.locales.admin.name,
      {method: 'GET'}
    ).then((response) => {
      return response.ok ? response.json() : Promise.reject(response);
    }).then((data) => {
      if (data.statusCode !== 1) {
        return null;
      }

      const compositePageData = data.outputData.compositePage;

      const titleInputElement = document.querySelector('[data-element="input-title"]');
      const SEOTitleInputElement = document.querySelector('[data-element="input-seo-title"]');
      const SEODescriptionTextareaElement = document.querySelector('[data-element="input-seo-description"]');
      const keywordsInputElement = document.querySelector('[data-element="input-keywords"]');

      if (titleInputElement !== null) {
        titleInputElement.value = compositePageData.title ?? '';
      }
      if (SEOTitleInputElement !== null) {
        SEOTitleInputElement.value = compositePageData.SEOTitle ?? '';
      }
      if (SEODescriptionTextareaElement !== null) {
        SEODescriptionTextareaElement.value = compositePageData.SEODescription ?? '';
      }
      if (keywordsInputElement !== null) {
        keywordsInputElement.value = (compositePageData.keywords ?? []).join(', ');
      }

      this.toggleActionButtonsVisibility(!!compositePageData.isPublished);

      this.renderBlocks(compositePageData.blocks ?? []);

      return compositePageData;
    }, (rejectionReason) => {
      this.page.showPopupNotification(rejectionReason, 0);
    });
  }

  /**
   * Загрузить данные страницы для локали
   *
   * @param {string} localeName
   * @returns {Promise<Object>}
   */
  loadCompositePageLocale(localeName) {
    return fetch(
      '/handler/compositePage/' + this.compositePageID + '?locale=' + localeName + '&localeMessage=' + this.page.core.locales.admin.name,
      {method: 'GET'}
    ).then((response) => {
      return response.ok ? response.json() : Promise.reject(response);
    }).then((data) => {
      if (data.statusCode !== 1) {
        return {};
      }
      return data.outputData.compositePage;
    });
  }

  /**
   * Отрисовать блоки
   *
   * @param {Array} blocks
   */
  renderBlocks(blocks) {
    const container = document.querySelector('[data-element="blocks-container"]');
    if (container === null) {
      return;
    }

    container.innerHTML = '';
    this.blocks.clear();

    blocks.forEach((block) => {
      this.blocks.set(block.id, block);
      const blockElement = this.createBlockElement(block);
      container.appendChild(blockElement);
    });

    this.initDragAndDrop();
    this.refreshBlockFormsLocale(
      this.page.core.locales.list.find((locale) => locale.name === this.currentLocaleName)
    );
  }

  initBlockDrag(blockElement) {
    const handle = blockElement.querySelector('.composite-page__block-drag-handle');
    if (handle === null) return;

    blockElement.removeAttribute('draggable');
    handle.setAttribute('draggable', 'true');

    handle.addEventListener('dragstart', (event) => {
      this.draggedElement = blockElement;

      // 1. Создаем плейсхолдер (он займет место в потоке)
      this._placeholder = document.createElement('div');
      this._placeholder.className = 'composite-page__placeholder';
      
      // Копируем высоту и отступы от блока
      const rect = blockElement.getBoundingClientRect();
      this._placeholder.style.height = rect.height + 'px';
      this._placeholder.style.marginTop = window.getComputedStyle(blockElement).marginTop;
      this._placeholder.style.marginBottom = window.getComputedStyle(blockElement).marginBottom;
      
      // Стили плейсхолдера
      this._placeholder.style.border = '2px dashed var(--color-brand-primary, #007bff)';
      this._placeholder.style.borderRadius = '8px';
      this._placeholder.style.backgroundColor = 'rgba(0,0,0,0.05)';
      this._placeholder.style.pointerEvents = 'none';
      this._placeholder.style.boxSizing = 'border-box';

      // 2. Вставляем плейсхолдер на место блока
      blockElement.parentNode.insertBefore(this._placeholder, blockElement);

      // 3. "Вырываем" сам блок из потока, чтобы он не занимал места и не двигал соседей
      // Мы делаем его absolute, но он остается в DOM, поэтому drag не сломается
      blockElement.style.position = 'absolute';
      blockElement.style.width = rect.width + 'px';
      blockElement.style.opacity = '0.4';
      blockElement.style.zIndex = '1000';
      // Смещаем его далеко за экран, чтобы он не перекрывал плейсхолдер
      blockElement.style.top = '-9999px'; 
      blockElement.style.left = '-9999px';

      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', blockElement.dataset.blockId);
    });

    handle.addEventListener('dragend', () => {
      this.finishDrag();
    });
  }

  /**
   * Создать DOM-элемент блока
   *
   * @param {Object} block
   * @returns {HTMLElement}
   */
  createBlockElement(block) {
    const blockElement = document.createElement('div');
    blockElement.classList.add('composite-page__block');
    blockElement.dataset.blockId = block.id;
    blockElement.dataset.blockType = block.type;

    const tplOptions = ['<option value="">По умолчанию</option>'];
    (block.availableTpls ?? []).forEach((tplName) => {
      const isSelected = block.tpl === tplName;
      tplOptions.push(`<option value="${this.escapeHtml(tplName)}"${isSelected ? ' selected' : ''}>${this.escapeHtml(tplName)}</option>`);
    });

    blockElement.innerHTML = `
      <div class="composite-page__block-header">
        <span class="composite-page__block-drag-handle" title="Перетащить" draggable="true">≡</span>
        <span class="composite-page__block-type">${this.escapeHtml(block.type)}</span>
        <span class="composite-page__block-id">#${block.id}</span>
      </div>
      <div class="composite-page__block-body">
        <label class="composite-page__block-field">
          <span class="composite-page__block-label">Заголовок блока</span>
          <input type="text" class="input form__input" data-element="block-input-title" value="${this.escapeHtml(block.title ?? '')}">
        </label>
        <label class="composite-page__block-field">
          <span class="composite-page__block-label">Содержимое блока</span>
          <textarea class="textarea form__textarea" data-element="block-input-content">${this.escapeHtml(block.content ?? '')}</textarea>
        </label>
        <label class="composite-page__block-field">
          <span class="composite-page__block-label">TPL-шаблон</span>
          <select class="input form__input" data-element="block-input-tpl">${tplOptions.join('')}</select>
        </label>
      </div>
      <div class="composite-page__block-panel">
        <button type="button" class="button button_default" data-action="save-block">Сохранить блок</button>
        <button type="button" class="button button_red" data-action="delete-block">Удалить блок</button>
      </div>
    `;

    const handle = blockElement.querySelector('.composite-page__block-drag-handle');
    if (handle !== null) {
      handle.setAttribute('draggable', 'true');

      handle.addEventListener('dragend', () => {
        this.finishDrag();
      });
    }

    blockElement.querySelector('[data-action="save-block"]').addEventListener('click', (event) => {
      event.preventDefault();
      this.saveBlock(block.id, blockElement);
    });

    blockElement.querySelector('[data-action="delete-block"]').addEventListener('click', (event) => {
      event.preventDefault();
      this.deleteBlock(block.id);
    });

    blockElement.querySelector('[data-element="block-input-tpl"]').addEventListener('change', (event) => {
      const blockData = this.blocks.get(block.id);
      if (blockData) {
        blockData.tpl = event.target.value;
      }
    });

    return blockElement;
  }

  /**
   * Завершение перетаскивания
   */
  finishDrag() {
    if (!this.draggedElement) return;

    const container = document.querySelector('[data-element="blocks-container"]');

    // Возвращаем стили блоку обратно
    this.draggedElement.style.position = '';
    this.draggedElement.style.width = '';
    this.draggedElement.style.opacity = '';
    this.draggedElement.style.zIndex = '';
    this.draggedElement.style.top = '';
    this.draggedElement.style.left = '';

    // Ставим на место плейсхолдера
    if (this._placeholder && this._placeholder.parentNode) {
      container.insertBefore(this.draggedElement, this._placeholder);
      this._placeholder.remove();
    } else {
      container.appendChild(this.draggedElement);
    }

    this._placeholder = null;
    this.draggedElement = null;

    this.saveBlocksOrder();
  }

  /**
   * Обновить язык внутри форм блоков
   *
   * @param {Object|null} locale
   */
  refreshBlockFormsLocale(locale) {
    if (!locale) {
      return;
    }

    this.blocks.forEach((block) => {
      const blockElement = document.querySelector(`.composite-page__block[data-block-id="${block.id}"]`);
      if (blockElement === null) {
        return;
      }

      const titleInputElement = blockElement.querySelector('[data-element="block-input-title"]');
      const contentTextareaElement = blockElement.querySelector('[data-element="block-input-content"]');

      if (titleInputElement !== null) {
        titleInputElement.setAttribute('name', 'block_title_' + locale.iso639_2);
      }
      if (contentTextareaElement !== null) {
        contentTextareaElement.setAttribute('name', 'block_content_' + locale.iso639_2);
      }

      // Загружаем тексты блока для выбранной локали
      fetch(
        '/handler/compositePage/' + this.compositePageID + '/block/' + block.id + '?locale=' + locale.name + '&localeMessage=' + this.page.core.locales.admin.name,
        {method: 'GET'}
      ).then((response) => {
        return response.ok ? response.json() : Promise.reject(response);
      }).then((data) => {
        if (data.statusCode === 1) {
          const blockLocaleData = data.outputData.block;
          if (titleInputElement !== null) {
            titleInputElement.value = blockLocaleData.title ?? '';
          }
          if (contentTextareaElement !== null) {
            contentTextareaElement.value = blockLocaleData.content ?? '';
          }
        }
      });
    });
  }

  /**
   * Инициализация drag-and-drop сортировки блоков
   */
    initDragAndDrop() {
    const container = document.querySelector('[data-element="blocks-container"]');
    if (container === null) return;

    container.addEventListener('drop', (event) => {
      event.preventDefault();
    });

    if (this._dragoverHandler) {
      container.removeEventListener('dragover', this._dragoverHandler);
    }

    this._dragoverHandler = (event) => {
      event.preventDefault();
      event.dataTransfer.dropEffect = 'move';

      if (!this.draggedElement || !this._placeholder) return;

      const clientY = event.clientY;

      // Берем все блоки, КРОМЕ вырванного из потока
      const blocks = Array.from(container.querySelectorAll('.composite-page__block'))
        .filter((b) => b !== this.draggedElement);

      let insertBeforeElement = null;

      for (const block of blocks) {
        const rect = block.getBoundingClientRect();
        const middleY = rect.top + rect.height / 2;

        // Если курсор выше середины блока
        if (clientY < middleY) {
          insertBeforeElement = block;
          break;
        }
      }

      // Двигаем плейсхолдер
      if (insertBeforeElement !== null) {
        if (insertBeforeElement.previousSibling !== this._placeholder) {
          container.insertBefore(this._placeholder, insertBeforeElement);
        }
      } else {
        if (container.lastElementChild !== this._placeholder) {
          container.appendChild(this._placeholder);
        }
      }
    };
    
    container.addEventListener('dragover', this._dragoverHandler);
  }

  /**
   * Сохранить порядок блоков
   */
  saveBlocksOrder() {
    const container = document.querySelector('[data-element="blocks-container"]');
    if (container === null) return;

    const orderedBlockIDs = Array.from(container.querySelectorAll('.composite-page__block'))
      .map((element) => parseInt(element.dataset.blockId, 10));

    const formData = new FormData();
    formData.append('block_ids', JSON.stringify(orderedBlockIDs));

    const request = new Interactive('request', {
      method: 'PATCH',
      url: '/handler/compositePage/' + this.compositePageID + '/blocks/reorder?localeMessage=' + this.page.core.locales.admin.name,
    });

    request.target.data = formData;
    request.target.send().then((data) => {
      if (data.statusCode !== 1) {
        this.page.showPopupNotification('Не удалось сохранить порядок блоков', 0);
      }
    });
  }

  /**
   * Сохранить блок
   *
   * @param {number} blockID
   * @param {HTMLElement} blockElement
   */
  saveBlock(blockID, blockElement) {
    const titleInputElement = blockElement.querySelector('[data-element="block-input-title"]');
    const contentTextareaElement = blockElement.querySelector('[data-element="block-input-content"]');
    const tplSelectElement = blockElement.querySelector('[data-element="block-input-tpl"]');

    const blockData = this.blocks.get(blockID);
    if (!blockData) {
      return;
    }

    const selectedLocale = this.page.core.locales.list.find((locale) => locale.name === this.currentLocaleName);
    if (!selectedLocale) {
      return;
    }

    const formData = new FormData();
    formData.append('block_id', blockID);
    formData.append('block_type', blockData.type);
    formData.append('block_tpl', tplSelectElement.value);
    formData.append('block_title', titleInputElement.value);
    formData.append('block_content', contentTextareaElement.value);
    formData.append('locale', selectedLocale.name);

    const request = new Interactive('request', {
      method: 'PATCH',
      url: '/handler/compositePage/' + this.compositePageID + '/block/' + blockID + '?localeMessage=' + this.page.core.locales.admin.name,
    });

    request.target.data = formData;
    request.target.send().then((data) => {
      if (data.statusCode === 1) {
        blockData.tpl = tplSelectElement.value;
        blockData.title = titleInputElement.value;
        blockData.content = contentTextareaElement.value;
      }
    });
  }

  /**
   * Удалить блок
   *
   * @param {number} blockID
   */
  deleteBlock(blockID) {
    const localeData = this.page.core.locales.admin;

    const interactiveModal = new Interactive('modal', {
      title: 'Удалить блок?',
      content: 'Блок будет удалён безвозвратно.'
    });

    interactiveModal.target.addButton('Удалить', () => {
      const request = new Interactive('request', {
        method: 'DELETE',
        url: '/handler/compositePage/' + this.compositePageID + '/block/' + blockID + '?localeMessage=' + localeData.name,
      });

      request.target.send().then((data) => {
        if (data.statusCode === 1) {
          this.blocks.delete(blockID);
          const blockElement = document.querySelector(`.composite-page__block[data-block-id="${blockID}"]`);
          if (blockElement !== null) {
            blockElement.remove();
          }
          interactiveModal.target.close();
        }
      });
    });

    interactiveModal.target.addButton('Отмена', () => {
      interactiveModal.target.close();
    });

    interactiveModal.assembly();
    document.body.appendChild(interactiveModal.target.element);
    interactiveModal.target.show();
  }

  /**
   * Инициализация кнопок
   *
   * @param {Object} localeData
   * @param {HTMLFormElement} elementForm
   */
  initButtons(localeData, elementForm) {
    this.buttons.viewOnSite = new Interactive('button');
    this.buttons.save = new Interactive('button');
    this.buttons.delete = new Interactive('button');
    this.buttons.publish = new Interactive('button');
    this.buttons.unpublish = new Interactive('button');
    this.buttons.addBlock = new Interactive('button');

    this.buttons.viewOnSite.target.setLabel(localeData.BUTTON_VIEW_ON_SITE_LABEL);
    this.buttons.delete.target.setLabel(localeData.BUTTON_DELETE_LABEL);
    this.buttons.publish.target.setLabel(localeData.BUTTON_PUBLISH_LABEL);
    this.buttons.unpublish.target.setLabel(localeData.BUTTON_UNPUBLISH_LABEL);
    this.buttons.save.target.setLabel(localeData.BUTTON_SAVE_LABEL);
    this.buttons.addBlock.target.setLabel('Добавить блок');

    this.buttons.viewOnSite.target.setStyle('default');
    this.buttons.unpublish.target.setStyle('red');
    this.buttons.publish.target.setStyle('green');
    this.buttons.delete.target.setStyle('red');
    this.buttons.save.target.setStyle('green');
    this.buttons.addBlock.target.setStyle('default');

    this.buttons.viewOnSite.target.setCallback((event) => {
      event.preventDefault();

      const nameInputElement = document.querySelector('[data-element="input-name"]');
      window.open(`/page/${nameInputElement.value}?locale=${this.currentLocaleName}`, '_blank');
    });

    this.buttons.save.target.setCallback((event) => {
      event.preventDefault();

      const form = new Interactive('form');
      form.target.replaceElement(elementForm);

      if (!form.target.checkRequiredFields()) {
        this.page.showPopupNotification('Заполните обязательные поля', 0);
        return;
      }

      const formData = new FormData(elementForm);

      const publishedDateInputElement = document.querySelector('[data-element="published-date-input"]');
      if (publishedDateInputElement !== null) {
        formData.append(publishedDateInputElement.name, publishedDateInputElement.value);
      }

      const request = new Interactive('request', {
        method: this.compositePageID === null || this.statusCode === 404 ? 'PUT' : 'PATCH',
        url: '/handler/compositePage?localeMessage=' + this.page.core.locales.admin.name
      });

      request.target.data = formData;

      request.target.send().then((data) => {
        if (data.statusCode === 1 && this.compositePageID === null) {
          if (data.outputData.hasOwnProperty('compositePage')) {
            const compositePageData = data.outputData.compositePage;
            window.location.href = '/admin/composite-page/' + compositePageData.id;
          }
        }
      });
    });

    this.buttons.delete.target.setCallback((event) => {
      event.preventDefault();

      const interactiveModal = new Interactive('modal', {
        title: 'Удалить сборную страницу?',
        content: 'Страница и все её блоки будут удалены безвозвратно.'
      });

      interactiveModal.target.addButton('Удалить', () => {
        const request = new Interactive('request', {
          method: 'DELETE',
          url: '/handler/compositePage/' + this.compositePageID + '?localeMessage=' + this.page.core.locales.admin.name,
        });

        request.target.send().then((data) => {
          if (data.statusCode === 1) {
            window.location.href = '/admin/composite-pages';
          }
        });
      });

      interactiveModal.target.addButton('Отмена', () => {
        interactiveModal.target.close();
      });

      interactiveModal.assembly();
      document.body.appendChild(interactiveModal.target.element);
      interactiveModal.target.show();
    });

    this.buttons.publish.target.setCallback((event) => {
      event.preventDefault();
      this.setPublished(true);
    });

    this.buttons.unpublish.target.setCallback((event) => {
      event.preventDefault();
      this.setPublished(false);
    });

    this.buttons.addBlock.target.setCallback((event) => {
      event.preventDefault();
      this.showAddBlockModal();
    });

    this.buttons.viewOnSite.assembly();
    this.buttons.save.assembly();
    this.buttons.delete.assembly();
    this.buttons.publish.assembly();
    this.buttons.unpublish.assembly();
    this.buttons.addBlock.assembly();

    const interactiveFooterContainer = document.querySelector('[data-element="panel"]');
    if (interactiveFooterContainer !== null) {
      interactiveFooterContainer.append(this.buttons.delete.target.element);
      interactiveFooterContainer.append(this.buttons.unpublish.target.element);
      interactiveFooterContainer.append(this.buttons.publish.target.element);
      interactiveFooterContainer.append(this.buttons.save.target.element);
    }

    const headerContainer = document.querySelector('[data-element="header-interactive"]');
    if (headerContainer !== null) {
      headerContainer.append(this.buttons.viewOnSite.target.element);
    }

    const blocksPanelContainer = document.querySelector('[data-element="blocks-panel"]');
    if (blocksPanelContainer !== null) {
      blocksPanelContainer.append(this.buttons.addBlock.target.element);
    }
  }

  /**
   * Показать / скрыть кнопки действий
   *
   * @param {boolean} isPublished
   */
  toggleActionButtonsVisibility(isPublished) {
    if (this.buttons.viewOnSite === null) {
      return;
    }

    this.buttons.viewOnSite.target.element.style.display = 'flex';
    this.buttons.unpublish.target.element.style.display = isPublished ? 'flex' : 'none';
    this.buttons.publish.target.element.style.display = isPublished ? 'none' : 'flex';
    this.buttons.delete.target.element.style.display = 'flex';
    this.buttons.save.target.element.style.display = 'flex';
  }

  /**
   * Опубликовать / снять с публикации
   *
   * @param {boolean} isPublished
   */
  setPublished(isPublished) {
    const formData = new FormData();
    formData.append('compositePage_id', this.compositePageID);
    formData.append('compositePage_is_published', isPublished ? 1 : 0);

    const request = new Interactive('request', {
      method: 'PATCH',
      url: '/handler/compositePage/' + this.compositePageID + '?localeMessage=' + this.page.core.locales.admin.name,
    });

    request.target.data = formData;

    request.target.send().then((data) => {
      if (data.statusCode === 1) {
        this.buttons.unpublish.target.element.style.display = isPublished ? 'flex' : 'none';
        this.buttons.publish.target.element.style.display = isPublished ? 'none' : 'flex';
      }
    });
  }

  /**
   * Инициализация управления блоками
   *
   * @param {Object} localeData
   */
  initBlocksManagement(localeData) {
    this.blocksContainer = document.querySelector('[data-element="blocks-container"]');
  }

  /**
   * Модальное окно добавления блока
   */
  showAddBlockModal() {
    const localeData = this.page.core.locales.admin;

    const interactiveModal = new Interactive('modal', {
      title: 'Добавить блок',
      content: 'Выберите тип блока и укажите начальные данные.'
    });

    const formElement = document.createElement('form');
    formElement.classList.add('form');

    const typeSelectElement = document.createElement('select');
    typeSelectElement.classList.add('input', 'form__input');
    typeSelectElement.setAttribute('name', 'block_type');
    ['text', 'image', 'gallery', 'html'].forEach((type) => {
      const option = document.createElement('option');
      option.value = type;
      option.textContent = type;
      typeSelectElement.appendChild(option);
    });

    const titleInputElement = document.createElement('input');
    titleInputElement.classList.add('input', 'form__input');
    titleInputElement.setAttribute('type', 'text');
    titleInputElement.setAttribute('name', 'block_title');
    titleInputElement.setAttribute('placeholder', 'Заголовок блока');

    const contentTextareaElement = document.createElement('textarea');
    contentTextareaElement.classList.add('textarea', 'form__textarea');
    contentTextareaElement.setAttribute('name', 'block_content');
    contentTextareaElement.setAttribute('placeholder', 'Содержимое блока');

    formElement.appendChild(typeSelectElement);
    formElement.appendChild(titleInputElement);
    formElement.appendChild(contentTextareaElement);

    // Заменяем content на форму
    interactiveModal.target.setContent(formElement.outerHTML);

    interactiveModal.target.addButton('Добавить', () => {
      const modalFormElement = interactiveModal.target.element.querySelector('form');
      if (modalFormElement === null) {
        return;
      }

      const formData = new FormData(modalFormElement);
      formData.append('locale', this.currentLocaleName);

      const request = new Interactive('request', {
        method: 'PUT',
        url: '/handler/compositePage/' + this.compositePageID + '/block?localeMessage=' + localeData.name,
      });

      request.target.data = formData;

      request.target.send().then((data) => {
        if (data.statusCode === 1 && data.outputData.hasOwnProperty('block')) {
          const blockData = data.outputData.block;
          this.blocks.set(blockData.id, blockData);

          const blockElement = this.createBlockElement(blockData);
          this.blocksContainer.appendChild(blockElement);
          this.initDragAndDrop();

          interactiveModal.target.close();
        }
      });
    });

    interactiveModal.target.addButton('Отмена', () => {
      interactiveModal.target.close();
    });

    interactiveModal.assembly();
    document.body.appendChild(interactiveModal.target.element);
    interactiveModal.target.show();
  }

  /**
   * Экранирование HTML
   *
   * @param {string} value
   * @returns {string}
   */
  escapeHtml(value) {
    if (value === null || value === undefined) {
      return '';
    }

    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
}