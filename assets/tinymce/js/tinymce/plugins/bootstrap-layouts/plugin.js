/**
 * TinyMCE Bootstrap Layouts Plugin
 */
(function() {
    'use strict';

    tinymce.PluginManager.add('bootstrap-layouts', function(editor) {
        var layouts = [
            {
                title: '1 Column (Full Width)',
                content: '<div class="container"><div class="row"><div class="col-12"><p>Content here</p></div></div></div>'
            },
            {
                title: '2 Columns (Equal)',
                content: '<div class="container"><div class="row"><div class="col-md-6"><p>Column 1</p></div><div class="col-md-6"><p>Column 2</p></div></div></div>'
            },
            {
                title: '2 Columns (1/3 - 2/3)',
                content: '<div class="container"><div class="row"><div class="col-md-4"><p>Sidebar</p></div><div class="col-md-8"><p>Main content</p></div></div></div>'
            },
            {
                title: '2 Columns (2/3 - 1/3)',
                content: '<div class="container"><div class="row"><div class="col-md-8"><p>Main content</p></div><div class="col-md-4"><p>Sidebar</p></div></div></div>'
            },
            {
                title: '3 Columns (Equal)',
                content: '<div class="container"><div class="row"><div class="col-md-4"><p>Column 1</p></div><div class="col-md-4"><p>Column 2</p></div><div class="col-md-4"><p>Column 3</p></div></div></div>'
            },
            {
                title: '4 Columns (Equal)',
                content: '<div class="container"><div class="row"><div class="col-md-3"><p>Column 1</p></div><div class="col-md-3"><p>Column 2</p></div><div class="col-md-3"><p>Column 3</p></div><div class="col-md-3"><p>Column 4</p></div></div></div>'
            },
            {
                title: 'Container Only',
                content: '<div class="container"><p>Content here</p></div>'
            },
            {
                title: 'Row Only',
                content: '<div class="row"><div class="col-12"><p>Content here</p></div></div>'
            }
        ];

        editor.ui.registry.addMenuButton('bootstrap-layouts', {
            text: 'Layouts',
            icon: 'template',
            fetch: function(callback) {
                var items = layouts.map(function(layout) {
                    return {
                        type: 'menuitem',
                        text: layout.title,
                        onAction: function() {
                            editor.insertContent(layout.content);
                        }
                    };
                });
                callback(items);
            }
        });

        return {
            getMetadata: function() {
                return {
                    name: 'Bootstrap Layouts',
                    url: 'https://github.com'
                };
            }
        };
    });
})();
