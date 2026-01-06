/**
 * TinyMCE Bootstrap Templates Plugin
 */
(function() {
    'use strict';

    tinymce.PluginManager.add('bootstrap-templates', function(editor) {
        var templates = [
            {
                title: 'Hero Section',
                content: '<div class="container py-5"><div class="row"><div class="col-lg-8 mx-auto text-center"><h1 class="display-4 fw-bold mb-4">Hero Title</h1><p class="lead mb-4">Hero description text goes here. Make it compelling and engaging.</p><a href="#" class="btn btn-primary btn-lg">Call to Action</a></div></div></div>'
            },
            {
                title: 'Two Column Text',
                content: '<div class="container py-4"><div class="row"><div class="col-md-6"><h3>Left Column</h3><p>Content for the left column goes here.</p></div><div class="col-md-6"><h3>Right Column</h3><p>Content for the right column goes here.</p></div></div></div>'
            },
            {
                title: 'Three Column Cards',
                content: '<div class="container py-4"><div class="row g-4"><div class="col-md-4"><div class="card border shadow-sm h-100"><div class="card-body"><h5 class="card-title">Card 1</h5><p class="card-text">Description for card 1.</p></div></div></div><div class="col-md-4"><div class="card border shadow-sm h-100"><div class="card-body"><h5 class="card-title">Card 2</h5><p class="card-text">Description for card 2.</p></div></div></div><div class="col-md-4"><div class="card border shadow-sm h-100"><div class="card-body"><h5 class="card-title">Card 3</h5><p class="card-text">Description for card 3.</p></div></div></div></div></div>'
            },
            {
                title: 'Image + Text (Left)',
                content: '<div class="container py-4"><div class="row align-items-center"><div class="col-md-6"><img src="https://via.placeholder.com/600x400" class="img-fluid rounded" alt="Image"></div><div class="col-md-6"><h3>Heading</h3><p>Content goes here. Replace with your text.</p></div></div></div>'
            },
            {
                title: 'Image + Text (Right)',
                content: '<div class="container py-4"><div class="row align-items-center"><div class="col-md-6"><h3>Heading</h3><p>Content goes here. Replace with your text.</p></div><div class="col-md-6"><img src="https://via.placeholder.com/600x400" class="img-fluid rounded" alt="Image"></div></div></div>'
            },
            {
                title: 'Call to Action',
                content: '<div class="container py-5"><div class="row"><div class="col-lg-8 mx-auto text-center bg-light rounded p-5"><h2 class="mb-4">Ready to Get Started?</h2><p class="lead mb-4">Join thousands of satisfied customers today.</p><a href="#" class="btn btn-primary btn-lg me-2">Get Started</a><a href="#" class="btn btn-outline-secondary btn-lg">Learn More</a></div></div></div>'
            },
            {
                title: 'Feature Grid',
                content: '<div class="container py-4"><div class="row g-4"><div class="col-md-3 text-center"><i class="fas fa-check-circle fa-3x text-primary mb-3"></i><h5>Feature 1</h5><p>Description</p></div><div class="col-md-3 text-center"><i class="fas fa-star fa-3x text-primary mb-3"></i><h5>Feature 2</h5><p>Description</p></div><div class="col-md-3 text-center"><i class="fas fa-heart fa-3x text-primary mb-3"></i><h5>Feature 3</h5><p>Description</p></div><div class="col-md-3 text-center"><i class="fas fa-rocket fa-3x text-primary mb-3"></i><h5>Feature 4</h5><p>Description</p></div></div></div>'
            },
            {
                title: 'Testimonial',
                content: '<div class="container py-4"><div class="row"><div class="col-lg-8 mx-auto"><div class="card border shadow-sm"><div class="card-body p-4"><p class="lead">"This is an amazing product! It has completely transformed how we work."</p><div class="d-flex align-items-center mt-3"><div class="ms-3"><h6 class="mb-0">John Doe</h6><small class="text-muted">CEO, Company</small></div></div></div></div></div></div></div>'
            },
            {
                title: 'Pricing Table',
                content: '<div class="container py-4"><div class="row g-4"><div class="col-md-4"><div class="card border shadow-sm"><div class="card-header bg-light text-center"><h4>Basic</h4></div><div class="card-body text-center"><h2 class="mb-4">$9<small class="text-muted">/mo</small></h2><ul class="list-unstyled mb-4"><li class="mb-2">✓ Feature 1</li><li class="mb-2">✓ Feature 2</li><li class="mb-2">✓ Feature 3</li></ul><a href="#" class="btn btn-outline-primary">Choose Plan</a></div></div></div><div class="col-md-4"><div class="card border-primary shadow"><div class="card-header bg-primary text-white text-center"><h4>Pro</h4></div><div class="card-body text-center"><h2 class="mb-4">$29<small class="text-muted">/mo</small></h2><ul class="list-unstyled mb-4"><li class="mb-2">✓ Everything in Basic</li><li class="mb-2">✓ Feature 4</li><li class="mb-2">✓ Feature 5</li></ul><a href="#" class="btn btn-primary">Choose Plan</a></div></div></div><div class="col-md-4"><div class="card border shadow-sm"><div class="card-header bg-light text-center"><h4>Enterprise</h4></div><div class="card-body text-center"><h2 class="mb-4">$99<small class="text-muted">/mo</small></h2><ul class="list-unstyled mb-4"><li class="mb-2">✓ Everything in Pro</li><li class="mb-2">✓ Priority Support</li><li class="mb-2">✓ Custom Features</li></ul><a href="#" class="btn btn-outline-primary">Contact Us</a></div></div></div></div></div>'
            },
            {
                title: 'Accordion',
                content: '<div class="container py-4"><div class="accordion" id="accordionExample"><div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">Item 1</button></h2><div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#accordionExample"><div class="accordion-body">Content for item 1</div></div></div><div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">Item 2</button></h2><div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#accordionExample"><div class="accordion-body">Content for item 2</div></div></div></div></div>'
            }
        ];

        editor.ui.registry.addMenuButton('bootstrap-templates', {
            text: 'Templates',
            icon: 'browse',
            fetch: function(callback) {
                var items = templates.map(function(template) {
                    return {
                        type: 'menuitem',
                        text: template.title,
                        onAction: function() {
                            editor.insertContent(template.content);
                        }
                    };
                });
                callback(items);
            }
        });

        return {
            getMetadata: function() {
                return {
                    name: 'Bootstrap Templates',
                    url: 'https://github.com'
                };
            }
        };
    });
})();
