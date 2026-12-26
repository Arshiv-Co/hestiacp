import { createConfirmationDialog } from './helpers';

// Displays page error message/notice in a confirmation dialog
export default function handleErrorMessage() {
	const errorMessage = document.querySelector('meta[name="panel-error"]').content;

	if (errorMessage) {
		createConfirmationDialog({ message: errorMessage });
	}
}
