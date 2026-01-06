/**
 * CKEditor Bootstrap Div Container Plugin
 */
(function() {
    CKEDITOR.plugins.add('bootstrapdiv', {
        requires: 'dialog',
        
        init: function(editor) {
            var pluginName = 'bootstrapdiv';
            
            // Register dialog
            CKEDITOR.dialog.add('bootstrapDivDialog', this.path + 'dialogs/div.js');
            
            // Add command
            editor.addCommand('createBootstrapDiv', new CKEDITOR.dialogCommand('bootstrapDivDialog'));
            
            // Add button
            editor.ui.addButton('CreateDiv', {
                label: 'Bootstrap Layout',
                command: 'createBootstrapDiv',
                toolbar: 'insert,10',
                icon: this.path + 'images/icon.png'
            });
        }
    });
})();
