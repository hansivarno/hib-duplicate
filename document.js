(() => {
	'use strict';
	const { plugins, editor, element, components } = wp;
	const data = window.hibDuplicateDocument;
	if (!editor.PluginPostStatusInfo || !data) return;
	const el = element.createElement;
	function duplicateSavedPost() {
		const form = document.createElement('form');
		form.action = data.endpoint;
		form.method = 'post';
		for (const [name, value] of Object.entries({ action: 'hib_duplicate', hib_copy: data.token })) {
			form.append(Object.assign(document.createElement('input'), {type: 'hidden', name, value}));
		}
		document.body.append(form);
		form.submit();
		form.remove();
	}
	plugins.registerPlugin('hib-duplicate-document', {
		render: () => el(editor.PluginPostStatusInfo, {}, el('div', {},
			el(components.Button, {variant: 'secondary', onClick: duplicateSavedPost}, data.label),
			el('p', {}, data.help)
		))
	});
})();
