(function () {
	'use strict';

	const list = document.querySelector('[data-jfci-list]');
	const addButton = document.querySelector('[data-jfci-add]');
	const template = document.querySelector('#jfci-item-template');

	if (!list || !addButton || !template) {
		return;
	}

	const getNextIndex = () => {
		const items = list.querySelectorAll('[data-jfci-item]');
		return items.length + Date.now();
	};

	addButton.addEventListener('click', () => {
		const index = String(getNextIndex());
		const html = template.innerHTML.replaceAll('__INDEX__', index);
		const wrapper = document.createElement('div');

		wrapper.innerHTML = html.trim();

		const newItem = wrapper.firstElementChild;

		if (newItem) {
			list.appendChild(newItem);
		}
	});

	list.addEventListener('click', (event) => {
		const removeButton = event.target.closest('[data-jfci-remove]');

		if (!removeButton) {
			return;
		}

		const item = removeButton.closest('[data-jfci-item]');

		if (item) {
			item.remove();
		}
	});
})();
