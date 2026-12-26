import handleAddIpLists from './addIpLists';
import alpineInit, { trackFormChanges } from './alpineInit';
import handleAutoTrimInputs from './autoTrimInputs';
import handleClipboardCopy from './clipboardCopy';
import handleConfirmAction from './confirmAction';
import handleCopyCreds from './copyCreds';
import handleCreateForms from './createForms';
import handleCronGenerator from './cronGenerator';
import handleDatabaseHints from './databaseHints';
import handleDiscardAllMail from './discardAllMail';
import handleDnsRecordHint from './dnsRecordHint';
import handleDocRootHint from './docRootHint';
import handleEditWebListeners from './editWebListeners';
import handleErrorMessage from './errorHandler';
import focusFirstInput from './focusFirstInput';
import handleFormSubmit from './formSubmit';
import handleFtpAccountHints from './ftpAccountHints';
import handleFtpAccounts from './ftpAccounts';
import handleIpListDataSource from './ipListDataSource';
import handleItemList from './itemList';
import handleListSorting from './listSorting';
import handleListUnitSelect from './listUnitSelect';
import handleNameServerInput from './nameServerInput';
import handlePageLoader from './pageLoader';
import handlePanelShell from './panelShell';
import handlePasswordInput from './passwordInput';
import initRrdCharts from './rrdCharts';
import handleShortcuts from './shortcuts';
import handleSyncEmailValues from './syncEmailValues';
import handleTabPanels from './tabPanels';
import handleThemeSwitch from './themeSwitch';
import handleToggleAdvanced from './toggleAdvanced';
import handleUnlimitedInput from './unlimitedInput';
import initWebTerminal from './webTerminal';

handlePanelShell();
handleThemeSwitch();
attachPage();

document.addEventListener('alpine:init', () => {
	alpineInit();
	handleShortcuts();
	attachPageAfterAlpine();
	handlePageLoader(() => {
		attachPageAfterAlpine();
		attachPage();
	});
});

// Runs for the first page and again for every page opened without a reload
function attachPage() {
	handleAddIpLists();
	handleAutoTrimInputs();
	handleConfirmAction();
	handleCopyCreds();
	handleClipboardCopy();
	handleCronGenerator();
	handleDiscardAllMail();
	handleDnsRecordHint();
	handleDocRootHint();
	handleEditWebListeners();
	handleFormSubmit();
	handleFtpAccounts();
	handleItemList();
	handleListSorting();
	handleListUnitSelect();
	handleNameServerInput();
	handlePasswordInput();
	handleCreateForms();
	handleSyncEmailValues();
	handleTabPanels();
	handleToggleAdvanced();
	initRrdCharts();
	initWebTerminal();
	focusFirstInput();
}

// The same, for the parts that read texts or state from Alpine stores
function attachPageAfterAlpine() {
	trackFormChanges();
	handleDatabaseHints();
	handleErrorMessage();
	handleFtpAccountHints();
	handleIpListDataSource();
	handleUnlimitedInput();
}
