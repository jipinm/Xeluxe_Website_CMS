/**
 * CKEditor Div Container Plugin for Bootstrap Layouts
 */
CKEDITOR.plugins.add('divarea', {
    requires: 'dialog',
    icons: 'creatediv',
    hidpi: true,
    
    init: function(editor) {
        var lang = editor.lang.divarea;
        
        editor.addCommand('createDiv', new CKEDITOR.dialogCommand('divDialog'));
        
        editor.ui.addButton('CreateDiv', {
            label: 'Create Div Container',
            command: 'createDiv',
            toolbar: 'insert'
        });
        
        CKEDITOR.dialog.add('divDialog', this.path + 'dialogs/div.js');
    }
});
