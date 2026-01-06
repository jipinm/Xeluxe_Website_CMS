/**
 * TinyMCE Configuration Module
 * Centralized configuration for all TinyMCE instances across the application
 * 
 * Usage:
 *   // Full editor with media library
 *   TinyMCEConfig.initFull('#my_content', 500, this, (editor) => { this.editor = editor; });
 *   
 *   // Simple editor without media/layouts
 *   TinyMCEConfig.initSimple('#short_desc', 200, (editor) => { this.descEditor = editor; });
 */

const TinyMCEConfig = {
    
    /**
     * Base configuration for full-featured editors
     */
    baseConfig: {
        menubar: true,
        plugins: [
            'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
            'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
            'insertdatetime', 'media', 'table', 'help', 'wordcount',
            'bootstrap-layouts', 'bootstrap-templates'
        ],
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | ' +
            'alignleft aligncenter alignright alignjustify | ' +
            'bullist numlist outdent indent | ' +
            'forecolor backcolor | ' +
            'link image media table | ' +
            'bootstrap-layouts bootstrap-templates addrowbelow | ' +
            'removeformat code fullscreen',
        toolbar_mode: 'wrap',
        content_css: [
            'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
            'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
        ],
        content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; }',
        contextmenu: 'addrowbelow | link image table',
        image_title: true,
        image_caption: true,
        image_advtab: true,
        image_description: true,
        automatic_uploads: false,
        file_picker_types: 'image',
        promotion: false,
        branding: false,
        resize: true,
        // URL handling - keep absolute URLs
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        document_base_url: window.location.origin + '/',
        // Link plugin configuration - ensure it works in Bootstrap modals
        link_assume_external_targets: false,
        link_context_toolbar: true,
        link_quicklink: true,
        target_list: [
            {title: 'None', value: ''},
            {title: 'New window', value: '_blank'},
            {title: 'Same window', value: '_self'}
        ]
    },

    /**
     * Simple editor configuration (no layouts/templates/media)
     */
    simpleConfig: {
        menubar: false,
        plugins: ['lists', 'link', 'code'],
        toolbar: 'undo redo | bold italic | bullist numlist | link | removeformat code',
        content_style: 'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; font-size: 14px; }'
    },

    /**
     * Setup function for full editors - adds custom buttons and behaviors
     * @param {Object} editor - TinyMCE editor instance
     */
    setupFullEditor: function(editor) {
        console.log('[TinyMCE] Setting up full editor:', editor.id);
        
        // Fix source code dialog textarea being disabled
        editor.on('ExecCommand', function(e) {
            if (e.command === 'mceCodeEditor') {
                setTimeout(function() {
                    const dialog = document.querySelector('.tox-dialog');
                    const textarea = document.querySelector('.tox-dialog textarea[name="code"]');
                    
                    if (dialog) {
                        dialog.style.pointerEvents = 'auto';
                    }
                    
                    if (textarea) {
                        textarea.disabled = false;
                        textarea.readOnly = false;
                        textarea.removeAttribute('disabled');
                        textarea.removeAttribute('readonly');
                        textarea.removeAttribute('aria-disabled');
                        textarea.style.pointerEvents = 'auto';
                        textarea.style.cursor = 'text';
                        textarea.style.userSelect = 'text';
                        textarea.style.opacity = '1';
                        textarea.focus();
                        console.log('[TinyMCE] Source code textarea enabled');
                    }
                }, 150);
            }
        });
        
        // Allow escaping from Bootstrap layouts with Ctrl+Enter
        editor.on('keydown', function(e) {
            if (e.keyCode === 13 && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                const node = editor.selection.getNode();
                const container = editor.dom.getParent(node, '.bootstrap-container') || 
                                editor.dom.getParent(node, '.container') || 
                                editor.dom.getParent(node, '.row');
                
                if (container) {
                    const newP = editor.dom.create('p', {}, '<br data-mce-bogus="1">');
                    editor.dom.insertAfter(newP, container);
                    editor.selection.setCursorLocation(newP, 0);
                    editor.nodeChanged();
                    console.log('[TinyMCE] Escaped from layout with Ctrl+Enter');
                }
            }
        });
        
        // Register "+ Row" button
        editor.ui.registry.addButton('addrowbelow', {
            text: '+ Row',
            tooltip: 'Add New Row Below Layout (Ctrl+Enter)',
            onAction: function() {
                const node = editor.selection.getNode();
                let container = editor.dom.getParent(node, '.bootstrap-container') ||
                              editor.dom.getParent(node, '.container') ||
                              editor.dom.getParent(node, '.row');
                
                if (container) {
                    const newP = editor.dom.create('p', {}, '<br data-mce-bogus="1">');
                    editor.dom.insertAfter(newP, container);
                    editor.selection.setCursorLocation(newP, 0);
                    editor.nodeChanged();
                    console.log('[TinyMCE] Row added below layout');
                } else {
                    editor.insertContent('<p><br></p>');
                }
            }
        });
        
        // Add context menu item
        editor.ui.registry.addContextMenu('addrowbelow', {
            update: function(element) {
                const node = editor.selection.getNode();
                const inLayout = editor.dom.getParent(node, '.bootstrap-container') ||
                               editor.dom.getParent(node, '.container') || 
                               editor.dom.getParent(node, '.row');
                
                if (inLayout) {
                    return [{
                        type: 'item',
                        text: 'Add Row Below',
                        onAction: function() {
                            let container = editor.dom.getParent(node, '.bootstrap-container') ||
                                          editor.dom.getParent(node, '.container') ||
                                          editor.dom.getParent(node, '.row');
                            
                            if (container) {
                                const newP = editor.dom.create('p', {}, '<br data-mce-bogus="1">');
                                editor.dom.insertAfter(newP, container);
                                editor.selection.setCursorLocation(newP, 0);
                                editor.nodeChanged();
                            }
                        }
                    }];
                }
                return [];
            }
        });
        
        console.log('[TinyMCE] Full editor setup complete');
    },

    /**
     * Setup function for simple editors - only adds source code fix
     * @param {Object} editor - TinyMCE editor instance
     */
    setupSimpleEditor: function(editor) {
        console.log('[TinyMCE] Setting up simple editor:', editor.id);
        
        // Fix source code dialog textarea being disabled
        editor.on('ExecCommand', function(e) {
            if (e.command === 'mceCodeEditor') {
                setTimeout(function() {
                    const dialog = document.querySelector('.tox-dialog');
                    const textarea = document.querySelector('.tox-dialog textarea[name="code"]');
                    
                    if (dialog) {
                        dialog.style.pointerEvents = 'auto';
                    }
                    
                    if (textarea) {
                        textarea.disabled = false;
                        textarea.readOnly = false;
                        textarea.removeAttribute('disabled');
                        textarea.removeAttribute('readonly');
                        textarea.removeAttribute('aria-disabled');
                        textarea.style.pointerEvents = 'auto';
                        textarea.style.cursor = 'text';
                        textarea.style.userSelect = 'text';
                        textarea.style.opacity = '1';
                        textarea.focus();
                    }
                }, 150);
            }
        });
    },

    /**
     * Create file picker callback for media library integration
     * @param {Object} classInstance - The class instance that has openMediaLibrary method
     * @returns {Function} Configured file picker callback
     */
    createMediaPickerCallback: function(classInstance) {
        return function(callback, value, meta) {
            console.log('[TinyMCE] File picker callback called:', { meta });
            
            if (meta.filetype === 'image') {
                setTimeout(function() {
                    try {
                        classInstance.openMediaLibrary(function(url) {
                            console.log('[TinyMCE] Media selected:', url);
                            callback(url, {
                                alt: '',
                                title: ''
                            });
                        });
                    } catch (e) {
                        console.error('[TinyMCE] Error opening media library:', e);
                    }
                }, 100);
            }
        };
    },

    /**
     * Initialize full-featured editor with layouts, templates, and media library
     * @param {string} selector - CSS selector for textarea (e.g., '#my_content')
     * @param {number} height - Editor height in pixels (default: 500)
     * @param {Object} classInstance - Class instance with openMediaLibrary method
     * @param {Function} onInit - Callback when editor is initialized, receives editor instance
     * @returns {Promise} Promise that resolves when editor is initialized
     */
    initFull: function(selector, height, classInstance, onInit) {
        console.log('[TinyMCE] Initializing full editor:', selector);
        
        const element = document.querySelector(selector);
        if (!element) {
            console.warn('[TinyMCE] Element not found:', selector);
            return Promise.reject(new Error('Element not found: ' + selector));
        }
        
        if (typeof tinymce === 'undefined') {
            console.error('[TinyMCE] TinyMCE library not loaded');
            return Promise.reject(new Error('TinyMCE library not loaded'));
        }
        
        const config = {
            selector: selector,
            height: height || 500,
            ...this.baseConfig,
            file_picker_callback: this.createMediaPickerCallback(classInstance),
            setup: this.setupFullEditor,
            init_instance_callback: function(editor) {
                console.log('[TinyMCE] Editor initialized:', editor.id);
                if (onInit) {
                    onInit(editor);
                }
            }
        };
        
        return tinymce.init(config);
    },

    /**
     * Initialize simple editor without media, layouts, or templates
     * @param {string} selector - CSS selector for textarea (e.g., '#short_description')
     * @param {number} height - Editor height in pixels (default: 200)
     * @param {Function} onInit - Callback when editor is initialized, receives editor instance
     * @returns {Promise} Promise that resolves when editor is initialized
     */
    initSimple: function(selector, height, onInit) {
        console.log('[TinyMCE] Initializing simple editor:', selector);
        
        const element = document.querySelector(selector);
        if (!element) {
            console.warn('[TinyMCE] Element not found:', selector);
            return Promise.reject(new Error('Element not found: ' + selector));
        }
        
        if (typeof tinymce === 'undefined') {
            console.error('[TinyMCE] TinyMCE library not loaded');
            return Promise.reject(new Error('TinyMCE library not loaded'));
        }
        
        const config = {
            selector: selector,
            height: height || 200,
            ...this.simpleConfig,
            setup: this.setupSimpleEditor,
            init_instance_callback: function(editor) {
                console.log('[TinyMCE] Simple editor initialized:', editor.id);
                if (onInit) {
                    onInit(editor);
                }
            }
        };
        
        return tinymce.init(config);
    },

    /**
     * Destroy/remove an editor instance
     * @param {string} selector - CSS selector for editor to remove
     */
    destroy: function(selector) {
        const editorId = selector.replace('#', '');
        const editor = tinymce.get(editorId);
        if (editor) {
            editor.remove();
            console.log('[TinyMCE] Editor removed:', editorId);
        }
    }
};

// Make it available globally
window.TinyMCEConfig = TinyMCEConfig;

console.log('[TinyMCE] Configuration module loaded');
