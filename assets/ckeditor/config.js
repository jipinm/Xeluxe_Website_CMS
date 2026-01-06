/**
 * @license Copyright (c) 2003-2023, CKSource Holding sp. z o.o. All rights reserved.
 * For licensing, see https://ckeditor.com/legal/ckeditor-oss-license
 */

CKEDITOR.editorConfig = function( config ) {
	// Disable version check to prevent CSP errors
	config.versionCheck = false;
	
	// Full toolbar with all 48 standard free plugins
	config.toolbarGroups = [
		{ name: 'document', groups: [ 'mode', 'document', 'doctools' ] },
		{ name: 'clipboard', groups: [ 'clipboard', 'undo' ] },
		{ name: 'editing', groups: [ 'find', 'selection', 'spellchecker', 'editing' ] },
		{ name: 'forms', groups: [ 'forms' ] },
		'/',
		{ name: 'basicstyles', groups: [ 'basicstyles', 'cleanup' ] },
		{ name: 'paragraph', groups: [ 'list', 'indent', 'blocks', 'align', 'bidi', 'paragraph' ] },
		{ name: 'links', groups: [ 'links' ] },
		{ name: 'insert', groups: [ 'insert' ] },
		'/',
		{ name: 'styles', groups: [ 'styles' ] },
		{ name: 'colors', groups: [ 'colors' ] },
		{ name: 'tools', groups: [ 'tools' ] },
		{ name: 'others', groups: [ 'others' ] },
		{ name: 'about', groups: [ 'about' ] }
	];

	// Don't remove any buttons - show all available
	config.removeButtons = '';

	// Extended format tags
	config.format_tags = 'p;h1;h2;h3;h4;h5;h6;pre;address;div';
	
	// Allow all content
	config.allowedContent = true;
	
	// Height
	config.height = 400;
	
	// Enable resize
	config.resize_enabled = true;
	
	// Enable all image dialog fields
	config.image_removeLinkByEmptyURL = false;
	config.image_previewText = ' ';
	
	// Disable any field restrictions
	CKEDITOR.on('dialogDefinition', function(ev) {
		var dialogName = ev.data.name;
		var dialogDefinition = ev.data.definition;
		
		if (dialogName === 'image') {
			var infoTab = dialogDefinition.getContents('info');
			if (infoTab) {
				// Enable all fields in the info tab
				var fields = ['txtUrl', 'txtAlt', 'txtWidth', 'txtHeight', 'txtBorder', 'txtHSpace', 'txtVSpace', 'cmbAlign'];
				fields.forEach(function(fieldId) {
					var field = infoTab.get(fieldId);
					if (field) {
						field.disabled = false;
						field.readOnly = false;
					}
				});
			}
		}
	});
};
