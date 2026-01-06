/**
 * CKEditor Bootstrap Templates Plugin
 */
CKEDITOR.plugins.add('templates', {
    requires: 'dialog',
    icons: 'templates',
    hidpi: true,
    
    init: function(editor) {
        editor.addCommand('templates', new CKEDITOR.dialogCommand('templatesDialog'));
        
        editor.ui.addButton('Templates', {
            label: 'Insert Template',
            command: 'templates',
            toolbar: 'insert'
        });
        
        CKEDITOR.dialog.add('templatesDialog', this.path + 'dialogs/templates.js');
    }
});
