/**
 * TinyMCE Bootstrap Modal Input Fix
 * Forces text inputs in TinyMCE dialogs to be functional inside Bootstrap modals
 */

(function() {
    'use strict';
    
    console.log('[TinyMCE Modal Fix] Initializing...');
    
    /**
     * Force enable input fields in TinyMCE dialogs
     */
    function forceEnableInputs() {
        // Find all TinyMCE dialog inputs
        const inputs = document.querySelectorAll(
            '.tox-dialog input[type="text"], ' +
            '.tox-dialog input[type="url"], ' +
            '.tox-dialog input[type="email"], ' +
            '.tox-dialog textarea'
        );
        
        inputs.forEach(input => {
            // Remove disabled/readonly attributes
            input.removeAttribute('disabled');
            input.removeAttribute('readonly');
            input.removeAttribute('aria-disabled');
            
            // Force styles
            input.style.pointerEvents = 'auto';
            input.style.cursor = 'text';
            input.style.userSelect = 'text';
            input.style.opacity = '1';
            
            console.log('[TinyMCE Modal Fix] Enabled input:', input);
        });
        
        // Also ensure dialog buttons are clickable
        const buttons = document.querySelectorAll('.tox-dialog button');
        buttons.forEach(button => {
            button.style.pointerEvents = 'auto';
            button.removeAttribute('disabled');
        });
        
        return inputs.length > 0;
    }
    
    /**
     * Watch for TinyMCE dialogs being opened
     */
    function watchForDialogs() {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) {
                        // Check if it's a TinyMCE dialog
                        if (node.classList && (node.classList.contains('tox-tinymce-aux') || node.classList.contains('tox-dialog-wrap'))) {
                            console.log('[TinyMCE Modal Fix] Dialog detected, forcing inputs...');
                            
                            // Wait for dialog to fully render
                            setTimeout(() => {
                                forceEnableInputs();
                                
                                // Keep forcing every 100ms for the first second
                                let attempts = 0;
                                const interval = setInterval(() => {
                                    forceEnableInputs();
                                    attempts++;
                                    if (attempts >= 10) {
                                        clearInterval(interval);
                                    }
                                }, 100);
                            }, 50);
                        }
                    }
                });
            });
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        console.log('[TinyMCE Modal Fix] Watching for dialogs...');
    }
    
    /**
     * Override Bootstrap modal focus enforcement
     */
    function disableBootstrapFocusTrap() {
        // Listen for when Bootstrap modal tries to enforce focus
        document.addEventListener('focusin', function(e) {
            // Check if focus is on a TinyMCE dialog or its elements
            const target = e.target;
            if (target && (target.closest('.tox-dialog') || target.closest('.tox-tinymce-aux'))) {
                // Stop Bootstrap from interfering
                e.stopImmediatePropagation();
                console.log('[TinyMCE Modal Fix] Prevented Bootstrap focus trap on:', target);
            }
        }, true);
        
        // Also handle click events to ensure buttons work
        document.addEventListener('click', function(e) {
            const target = e.target;
            if (target && target.closest('.tox-dialog button')) {
                console.log('[TinyMCE Modal Fix] Button click detected:', target);
                // Allow the event to proceed normally
            }
        }, true);
    }
    
    /**
     * Initialize on DOM ready
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            watchForDialogs();
            disableBootstrapFocusTrap();
        });
    } else {
        watchForDialogs();
        disableBootstrapFocusTrap();
    }
    
    // Also expose globally for manual triggering
    window.fixTinyMCEInputs = forceEnableInputs;
    
    console.log('[TinyMCE Modal Fix] Loaded successfully');
})();
