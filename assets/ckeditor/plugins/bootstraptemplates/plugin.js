/**
 * CKEditor Bootstrap Templates Plugin
 */
(function() {
    CKEDITOR.plugins.add('bootstraptemplates', {
        requires: 'dialog',
        
        init: function(editor) {
            var pluginName = 'bootstraptemplates';
            
            // Register dialog
            CKEDITOR.dialog.add('bootstrapTemplatesDialog', this.path + 'dialogs/templates.js');
            
            // Add command
            editor.addCommand('insertBootstrapTemplate', new CKEDITOR.dialogCommand('bootstrapTemplatesDialog'));
            
            // Add button
            editor.ui.addButton('Templates', {
                label: 'Bootstrap Templates',
                command: 'insertBootstrapTemplate',
                toolbar: 'insert,11',
                icon: this.path + 'images/icon.png'
            });
        }
    });
})();
