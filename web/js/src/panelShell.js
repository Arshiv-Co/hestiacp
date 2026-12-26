// Panel shell: side menu on small screens and the shortcuts dialog
export default function handlePanelShell() {
	const menu = document.querySelector('.side');
	if (!menu) {
		return;
	}

	function setOpen(isOpen) {
		const opener = document.querySelector('.menu-button');
		document.body.classList.toggle('is-menu-open', isOpen);
		opener.setAttribute('aria-expanded', String(isOpen));
		(isOpen ? menu.querySelector('.side-close') : opener).focus();
	}

	// WHY: the page header is renewed on every page, so its buttons are found when they are clicked
	document.addEventListener('click', ({ target }) => {
		if (target.closest('[data-menu-toggle]')) {
			setOpen(!document.body.classList.contains('is-menu-open'));
		} else if (target.closest('[data-open-shortcuts]')) {
			document.querySelector('dialog.shortcuts').showModal();
		}
	});
	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape' && document.body.classList.contains('is-menu-open')) {
			setOpen(false);
		}
	});
}
