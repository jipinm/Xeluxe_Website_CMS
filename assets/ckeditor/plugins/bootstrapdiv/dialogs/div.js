/**
 * CKEditor Bootstrap Div Container Dialog
 */
CKEDITOR.dialog.add('bootstrapDivDialog', function(editor) {
    return {
        title: 'Insert Bootstrap Layout',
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
                            ['Single Column (Full Width)', 'col-12'],
                            ['Two Columns (Equal 50/50)', 'row-2-equal'],
                            ['Two Columns (33% / 67%)', 'row-2-third'],
                            ['Two Columns (67% / 33%)', 'row-2-third-reverse'],
                            ['Three Columns (Equal)', 'row-3-equal'],
                            ['Four Columns (Equal)', 'row-4-equal'],
                            ['Bootstrap Container', 'container'],
                            ['Bootstrap Row', 'row']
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
                        label: 'Element ID',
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
            var additionalClass = cssClass ? ' ' + cssClass : '';
            var idAttr = id ? ' id="' + id + '"' : '';
            
            switch(layout) {
                case 'col-12':
                    html = '<div class="col-12' + additionalClass + '"' + idAttr + '><p>Content here</p></div>';
                    break;
                case 'row-2-equal':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '>' +
                           '<div class="col-md-6"><p>Column 1 content</p></div>' +
                           '<div class="col-md-6"><p>Column 2 content</p></div>' +
                           '</div>';
                    break;
                case 'row-2-third':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '>' +
                           '<div class="col-md-4"><p>Sidebar content</p></div>' +
                           '<div class="col-md-8"><p>Main content</p></div>' +
                           '</div>';
                    break;
                case 'row-2-third-reverse':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '>' +
                           '<div class="col-md-8"><p>Main content</p></div>' +
                           '<div class="col-md-4"><p>Sidebar content</p></div>' +
                           '</div>';
                    break;
                case 'row-3-equal':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '>' +
                           '<div class="col-md-4"><p>Column 1</p></div>' +
                           '<div class="col-md-4"><p>Column 2</p></div>' +
                           '<div class="col-md-4"><p>Column 3</p></div>' +
                           '</div>';
                    break;
                case 'row-4-equal':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '>' +
                           '<div class="col-md-3"><p>Column 1</p></div>' +
                           '<div class="col-md-3"><p>Column 2</p></div>' +
                           '<div class="col-md-3"><p>Column 3</p></div>' +
                           '<div class="col-md-3"><p>Column 4</p></div>' +
                           '</div>';
                    break;
                case 'container':
                    html = '<div class="container' + additionalClass + '"' + idAttr + '><p>Container content</p></div>';
                    break;
                case 'row':
                    html = '<div class="row' + additionalClass + '"' + idAttr + '><div class="col-12"><p>Row content</p></div></div>';
                    break;
            }
            
            editor.insertHtml(html);
        }
    };
});
