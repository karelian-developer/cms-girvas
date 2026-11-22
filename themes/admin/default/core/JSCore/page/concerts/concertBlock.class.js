'use strict';

import {Interactive} from "../../../../../../../core/JSLibrary/interactive.class.js";

export class ConcertBlock {
  static createElement(concertData = {}) {
    let concertID, concertCategoryID, concertTitle, concertTitlePlatform, concertLink, concertDateUnix, concertCity;

    concertID = (concertData.hasOwnProperty('id')) ? concertData.id : 0;
    concertCategoryID = (concertData.hasOwnProperty('categoryID')) ? concertData.categoryID : 0;
    concertTitle = (concertData.hasOwnProperty('title')) ? concertData.title : '';
    concertTitlePlatform = (concertData.hasOwnProperty('titlePlatform')) ? concertData.titlePlatform : '';
    concertLink = (concertData.hasOwnProperty('link')) ? concertData.link : '';
    concertDateUnix = (concertData.hasOwnProperty('date')) ? concertData.date : 0;
    concertCity = (concertData.hasOwnProperty('city')) ? concertData.city : '';

    let concertFormContainerElement = document.createElement('div');
    let concertFormElement = document.createElement('form');

    concertFormContainerElement.classList.add('concert');
    concertFormElement.classList.add('concert__form');
    concertFormElement.classList.add('form');
    
    let interactiveChoicesConcertCategoryID = new Interactive('choices');
    interactiveChoicesConcertCategoryID.target.addItem('Сборный', 1);
    interactiveChoicesConcertCategoryID.target.addItem('Сольный', 2);
    interactiveChoicesConcertCategoryID.target.setItemSelectedIndex(Number(concertCategoryID) - 1);

    interactiveChoicesConcertCategoryID.target.setName('concert_category_id');
    interactiveChoicesConcertCategoryID.assembly();

    let concertFormInputIDElement = document.createElement('input');
    let concertFormInputTitleElement = document.createElement('input');
    let concertFormInputTitlePlatformElement = document.createElement('input');
    let concertFormInputLinkElement = document.createElement('input');
    let concertFormInputDatetimeElement = document.createElement('input');
    let concertFormInputCityElement = document.createElement('input');
    let concertFormInputDeleteElement = document.createElement('button');
    let concertFormInputSaveElement = document.createElement('button');

    concertFormInputIDElement.setAttribute('type', 'hidden');
    concertFormInputIDElement.setAttribute('name', 'concert_id');
    concertFormInputIDElement.setAttribute('required', '');
    concertFormInputTitleElement.setAttribute('type', 'text');
    concertFormInputTitleElement.setAttribute('name', 'concert_title');
    concertFormInputTitleElement.setAttribute('required', '');
    concertFormInputTitleElement.setAttribute('placeholder', 'Название концерта');
    concertFormInputTitlePlatformElement.setAttribute('type', 'text');
    concertFormInputTitlePlatformElement.setAttribute('name', 'concert_title_platform');
    concertFormInputTitlePlatformElement.setAttribute('required', '');
    concertFormInputTitlePlatformElement.setAttribute('placeholder', 'Название платформы');
    concertFormInputLinkElement.setAttribute('type', 'text');
    concertFormInputLinkElement.setAttribute('name', 'concert_link');
    concertFormInputLinkElement.setAttribute('required', '');
    concertFormInputLinkElement.setAttribute('placeholder', 'Ссылка на покупку билетов');
    concertFormInputDatetimeElement.setAttribute('type', 'datetime-local');
    concertFormInputDatetimeElement.setAttribute('name', 'concert_date');
    concertFormInputDatetimeElement.setAttribute('required', '');
    concertFormInputCityElement.setAttribute('type', 'text');
    concertFormInputCityElement.setAttribute('name', 'concert_city');
    concertFormInputCityElement.setAttribute('required', '');
    concertFormInputCityElement.setAttribute('placeholder', 'Название города');

    concertFormInputTitleElement.classList.add('form__input');
    concertFormInputTitleElement.classList.add('input');
    concertFormInputTitlePlatformElement.classList.add('form__input');
    concertFormInputTitlePlatformElement.classList.add('input');
    concertFormInputLinkElement.classList.add('form__input');
    concertFormInputLinkElement.classList.add('input');
    concertFormInputDatetimeElement.classList.add('form__input');
    concertFormInputDatetimeElement.classList.add('input');
    concertFormInputCityElement.classList.add('form__input');
    concertFormInputCityElement.classList.add('input');
    concertFormInputDeleteElement.classList.add('form__button');
    concertFormInputDeleteElement.classList.add('button');
    concertFormInputSaveElement.classList.add('form__button');
    concertFormInputSaveElement.classList.add('button');

    concertFormInputIDElement.setAttribute('value', concertID);
    concertFormInputTitleElement.setAttribute('value', concertTitle);
    concertFormInputTitlePlatformElement.setAttribute('value', concertTitlePlatform);
    concertFormInputLinkElement.setAttribute('value', concertLink);
    concertFormInputCityElement.setAttribute('value', concertCity);

    let concertDate = new Date(Number(concertDateUnix) * 1000);
    let concertDateYear = concertDate.getFullYear();
    let concertDateMonth = ('0' + (concertDate.getMonth() + 1)).slice(-2);
    let concertDateDay = ('0' + concertDate.getDate()).slice(-2);
    let concertTimeHours = ('0' + concertDate.getHours()).slice(-2);
    let concertTimeMinutes = ('0' + concertDate.getMinutes()).slice(-2);

    let concertDateRFC = `${concertDateYear}-${concertDateMonth}-${concertDateDay}T${concertTimeHours}:${concertTimeMinutes}`;

    concertFormInputDatetimeElement.setAttribute('min', concertDateRFC);
    concertFormInputDatetimeElement.setAttribute('value', concertDateRFC);

    concertFormInputDeleteElement.innerHTML = 'Удалить';
    concertFormInputSaveElement.innerHTML = 'Сохранить';

    concertFormElement.appendChild(concertFormInputIDElement);
    concertFormElement.appendChild(concertFormInputTitleElement);
    concertFormElement.appendChild(concertFormInputTitlePlatformElement);
    concertFormElement.appendChild(concertFormInputLinkElement);
    concertFormElement.appendChild(concertFormInputDatetimeElement);
    concertFormElement.appendChild(concertFormInputCityElement);
    concertFormElement.appendChild(interactiveChoicesConcertCategoryID.target.element);

    let form = new Interactive('form');
    form.target.replaceElement(concertFormElement);

    concertFormInputSaveElement.addEventListener('click', (event) => {
      event.preventDefault();
      
      if (form.target.checkRequiredFields()) {
        let formData = new FormData(concertFormElement);
        let request = new Interactive('request', {
          method: (concertID != 0) ? 'PATCH' : 'PUT',
          url: '/handler/concert'
        });

        request.target.data = formData;

        request.target.send().then((data) => {
          if (data.statusCode == 1) {
            if (concertID == 0) {
              concertID = data.outputData.concert.id;
              concertFormInputIDElement.setAttribute('value', data.outputData.concert.id);
            }
          }
        });
      }
    });

    concertFormInputDeleteElement.addEventListener('click', (event) => {
      event.preventDefault();

      if (concertID != 0) {
        let formData = new FormData(concertFormElement);
        let request = new Interactive('request', {
          method: 'DELETE',
          url: '/handler/concert'
        });

        request.target.data = formData;

        request.target.send().then((data) => {
          if (data.statusCode == 1) {
            concertFormContainerElement.remove();
          }
        });
      } else {
        concertFormContainerElement.remove();
      }
    });

    concertFormElement.appendChild(concertFormInputDeleteElement);
    concertFormElement.appendChild(concertFormInputSaveElement);

    concertFormContainerElement.appendChild(concertFormElement);
    return concertFormContainerElement;
  }
}