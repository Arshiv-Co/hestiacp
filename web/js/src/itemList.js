// Sites and customers lists: search, status filter, sorting, selection and bulk actions
import { createConfirmationDialog, showSpinner } from './helpers';

export default function handleItemList() {
	const root = document.querySelector('[data-list]');
	if (!root) {
		return;
	}

	const list = root.querySelector('[data-list-items]');
	const items = Array.from(list.children);
	const search = root.querySelector('[data-list-search]');
	const sort = root.querySelector('[data-list-sort]');
	const filters = Array.from(root.querySelectorAll('[data-list-filter]'));
	const empty = root.querySelector('[data-list-empty]');
	const bulk = root.querySelector('[data-list-bulk]');
	const selectAll = root.querySelector('[data-list-all]');
	let state = 'all';

	const checkboxOf = (item) => item.querySelector('.js-unit-checkbox');

	// #region Search, filter and sort
	function applyFilter() {
		const query = search.value.trim().toLowerCase();
		for (const item of items) {
			const isMatch =
				item.dataset.search.toLowerCase().includes(query) &&
				(state === 'all' || item.dataset.state === state);
			item.hidden = !isMatch;

			// WHY: a hidden item must never be part of a bulk action
			const checkbox = checkboxOf(item);
			if (!isMatch && checkbox) {
				checkbox.checked = false;
			}
		}
		empty.hidden = items.some((item) => !item.hidden);
		updateSelection();
	}

	function setState(value) {
		state = value;
		for (const button of filters) {
			button.setAttribute('aria-pressed', String(button.dataset.listFilter === value));
		}
		applyFilter();
	}

	function applySort() {
		const key = sort.value;
		const compare =
			key === 'name'
				? (a, b) => a.dataset.name.localeCompare(b.dataset.name)
				: (a, b) => Number(b.dataset[key]) - Number(a.dataset[key]);
		list.append(...items.sort(compare));
	}

	search.addEventListener('input', applyFilter);
	sort.addEventListener('change', applySort);
	for (const button of filters) {
		button.addEventListener('click', () => setState(button.dataset.listFilter));
	}
	root.querySelector('[data-list-reset]').addEventListener('click', () => {
		search.value = '';
		setState('all');
		search.focus();
	});
	// #endregion

	// #region Selection and bulk actions
	function updateSelection() {
		if (!bulk) {
			return;
		}
		const selected = items.filter((item) => checkboxOf(item)?.checked);
		const visible = items.filter((item) => !item.hidden);
		for (const item of items) {
			item.classList.toggle('selected', selected.includes(item));
		}
		bulk.hidden = selected.length === 0;
		const label = bulk.querySelector('[data-list-selected]');
		const count = selected.length.toLocaleString(document.documentElement.lang);
		label.textContent = label.dataset.text.replace('{n}', count);
		if (selectAll) {
			selectAll.checked = selected.length > 0 && selected.length === visible.length;
			selectAll.indeterminate = selected.length > 0 && !selectAll.checked;
		}
	}

	function selectVisible(isChecked) {
		for (const item of items) {
			if (!item.hidden) {
				checkboxOf(item).checked = isChecked;
			}
		}
		updateSelection();
	}

	if (bulk) {
		list.addEventListener('change', updateSelection);
		selectAll?.addEventListener('change', () => selectVisible(selectAll.checked));
		bulk.querySelector('[data-list-clear]').addEventListener('click', () => selectVisible(false));
		bulk.addEventListener('submit', (event) => {
			event.preventDefault();
			const action = bulk.elements.action.selectedOptions[0].textContent.trim();
			createConfirmationDialog({
				title: action,
				message: bulk.dataset.confirmMessage,
				onConfirm: () => {
					for (const item of items.filter((item) => checkboxOf(item).checked)) {
						const input = document.createElement('input');
						input.type = 'hidden';
						input.name = checkboxOf(item).name;
						input.value = item.dataset.name;
						bulk.append(input);
					}
					showSpinner();
					bulk.submit();
				},
			});
		});
	}
	// #endregion

	applySort();
	// The browser may restore a typed search or ticked boxes after "back"
	applyFilter();
}
