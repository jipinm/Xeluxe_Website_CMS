/**
 * CKEditor Div Container Dialog
 */
CKEDITOR.dialog.add('divDialog', function(editor) {
    return {
        title: 'Create Div Container',
        minWidth: 400,
        minHeight: 200,
        contents: [
            {
                id: 'info',
                label: 'Settings',
                elements: [
                    {
                        type: 'select',
                        id: 'layout',
                        label: 'Layout Type',
                        items: [
                            ['Single Column', 'col-12'],
                            ['Two Columns (Equal)', 'row-2-equal'],
                            ['Two Columns (1/3 - 2/3)', 'row-2-third'],
                            ['Two Columns (2/3 - 1/3)', 'row-2-third-reverse'],
                            ['Three Columns (Equal)', 'row-3-equal'],
                            ['Four Columns (Equal)', 'row-4-equal'],
                            ['Custom Container', 'container'],
                            ['Custom Row', 'row']
                        ],
                        'default': 'row-2-equal'
                    },
                    {
                        type: 'text',
                        id: 'cssClass',
                        label: 'Additional CSS Classes',
                        'default': ''
                    },
                    {
                        type: 'text',
                        id: 'id',
                        label: 'ID',
                        'default': ''
                    }
                ]
            }
        ],
        onOk: function() {
            var dialog = this;
            var layout = dialog.getValueOf('info', 'layout');
            var cssClass = dialog.getValueOf('info', 'cssClass');
            var id = dialog.getValueOf('info', 'id');
            
            var html = '';
            
            switch(layout) {
                case 'col-12':
                    html = '<div class="col-12' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '><p>Content here</p></div>';
                    break;
                case 'row-2-equal':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '>' +
                           '<div class="col-md-6"><p>Column 1</p></div>' +
                           '<div class="col-md-6"><p>Column 2</p></div>' +
                           '</div>';
                    break;
                case 'row-2-third':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '>' +
                           '<div class="col-md-4"><p>Column 1</p></div>' +
                           '<div class="col-md-8"><p>Column 2</p></div>' +
                           '</div>';
                    break;
                case 'row-2-third-reverse':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '>' +
                           '<div class="col-md-8"><p>Column 1</p></div>' +
                           '<div class="col-md-4"><p>Column 2</p></div>' +
                           '</div>';
                    break;
                case 'row-3-equal':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '>' +
                           '<div class="col-md-4"><p>Column 1</p></div>' +
                           '<div class="col-md-4"><p>Column 2</p></div>' +
                           '<div class="col-md-4"><p>Column 3</p></div>' +
                           '</div>';
                    break;
                case 'row-4-equal':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '>' +
                           '<div class="col-md-3"><p>Column 1</p></div>' +
                           '<div class="col-md-3"><p>Column 2</p></div>' +
                           '<div class="col-md-3"><p>Column 3</p></div>' +
                           '<div class="col-md-3"><p>Column 4</p></div>' +
                           '</div>';
                    break;
                case 'container':
                    html = '<div class="container' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '><p>Content here</p></div>';
                    break;
                case 'row':
                    html = '<div class="row' + (cssClass ? ' ' + cssClass : '') + '"' + (id ? ' id="' + id + '"' : '') + '><p>Content here</p></div>';
                    break;
            }
            
            var element = CKEDITOR.dom.element.createFromHtml(html);
            editor.insertElement(element);
        }
    };
});
