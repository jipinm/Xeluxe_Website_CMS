/**
 * CKEditor Bootstrap Templates Dialog
 */
CKEDITOR.dialog.add('bootstrapTemplatesDialog', function(editor) {
    var templates = {
        'hero-section': {
            title: 'Hero Section',
            description: 'Full-width hero section with title and subtitle',
            html: '<div class="container-fluid bg-light py-5">' +
                  '<div class="container text-center">' +
                  '<h1 class="display-4 fw-bold">Hero Title</h1>' +
                  '<p class="lead">Hero subtitle or description goes here</p>' +
                  '<a href="#" class="btn btn-primary btn-lg">Call to Action</a>' +
                  '</div></div>'
        },
        'two-column-text': {
            title: 'Two Column Text',
            description: 'Two equal columns with text content',
            html: '<div class="row mb-4">' +
                  '<div class="col-md-6">' +
                  '<h3>Column 1 Title</h3>' +
                  '<p>Content for the first column goes here.</p>' +
                  '</div>' +
                  '<div class="col-md-6">' +
                  '<h3>Column 2 Title</h3>' +
                  '<p>Content for the second column goes here.</p>' +
                  '</div></div>'
        },
        'three-column-cards': {
            title: 'Three Column Cards',
            description: 'Three equal columns with card layout',
            html: '<div class="row mb-4">' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card border shadow-sm h-100">' +
                  '<div class="card-body">' +
                  '<h5 class="card-title">Card 1</h5>' +
                  '<p class="card-text">Card content here.</p>' +
                  '</div></div></div>' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card border shadow-sm h-100">' +
                  '<div class="card-body">' +
                  '<h5 class="card-title">Card 2</h5>' +
                  '<p class="card-text">Card content here.</p>' +
                  '</div></div></div>' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card border shadow-sm h-100">' +
                  '<div class="card-body">' +
                  '<h5 class="card-title">Card 3</h5>' +
                  '<p class="card-text">Card content here.</p>' +
                  '</div></div></div></div>'
        },
        'image-text': {
            title: 'Image with Text',
            description: 'Image on left, text on right',
            html: '<div class="row align-items-center mb-4">' +
                  '<div class="col-md-6">' +
                  '<img src="https://via.placeholder.com/600x400" class="img-fluid rounded" alt="Placeholder">' +
                  '</div>' +
                  '<div class="col-md-6">' +
                  '<h3>Section Title</h3>' +
                  '<p>Text content goes here. Replace the placeholder image with your own.</p>' +
                  '</div></div>'
        },
        'text-image': {
            title: 'Text with Image',
            description: 'Text on left, image on right',
            html: '<div class="row align-items-center mb-4">' +
                  '<div class="col-md-6">' +
                  '<h3>Section Title</h3>' +
                  '<p>Text content goes here. Replace the placeholder image with your own.</p>' +
                  '</div>' +
                  '<div class="col-md-6">' +
                  '<img src="https://via.placeholder.com/600x400" class="img-fluid rounded" alt="Placeholder">' +
                  '</div></div>'
        },
        'call-to-action': {
            title: 'Call to Action',
            description: 'Centered CTA section with button',
            html: '<div class="text-center bg-primary text-white p-5 rounded mb-4">' +
                  '<h2>Ready to Get Started?</h2>' +
                  '<p class="lead">Join us today and experience the difference.</p>' +
                  '<a href="#" class="btn btn-light btn-lg">Get Started Now</a>' +
                  '</div>'
        },
        'features-grid': {
            title: 'Features Grid (4 columns)',
            description: 'Four column grid for features',
            html: '<div class="row text-center mb-4">' +
                  '<div class="col-md-3">' +
                  '<i class="fas fa-star fa-3x mb-3 text-primary"></i>' +
                  '<h5>Feature 1</h5>' +
                  '<p>Feature description</p>' +
                  '</div>' +
                  '<div class="col-md-3">' +
                  '<i class="fas fa-heart fa-3x mb-3 text-primary"></i>' +
                  '<h5>Feature 2</h5>' +
                  '<p>Feature description</p>' +
                  '</div>' +
                  '<div class="col-md-3">' +
                  '<i class="fas fa-rocket fa-3x mb-3 text-primary"></i>' +
                  '<h5>Feature 3</h5>' +
                  '<p>Feature description</p>' +
                  '</div>' +
                  '<div class="col-md-3">' +
                  '<i class="fas fa-shield-alt fa-3x mb-3 text-primary"></i>' +
                  '<h5>Feature 4</h5>' +
                  '<p>Feature description</p>' +
                  '</div></div>'
        },
        'testimonial': {
            title: 'Testimonial',
            description: 'Customer testimonial card',
            html: '<div class="card border shadow-sm mb-4">' +
                  '<div class="card-body">' +
                  '<blockquote class="blockquote mb-0">' +
                  '<p>"This is an amazing testimonial from a satisfied customer."</p>' +
                  '<footer class="blockquote-footer">Customer Name <cite title="Source Title">Company Name</cite></footer>' +
                  '</blockquote>' +
                  '</div></div>'
        },
        'pricing-table': {
            title: 'Pricing Table (3 columns)',
            description: 'Three column pricing comparison',
            html: '<div class="row mb-4">' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card text-center border shadow-sm h-100">' +
                  '<div class="card-header bg-light"><h4 class="my-0">Basic</h4></div>' +
                  '<div class="card-body">' +
                  '<h2 class="mb-3">$19<small class="text-muted">/mo</small></h2>' +
                  '<ul class="list-unstyled mb-4"><li>Feature 1</li><li>Feature 2</li><li>Feature 3</li></ul>' +
                  '<a href="#" class="btn btn-outline-primary">Choose Plan</a>' +
                  '</div></div></div>' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card text-center border-primary shadow h-100">' +
                  '<div class="card-header bg-primary text-white"><h4 class="my-0">Pro</h4></div>' +
                  '<div class="card-body">' +
                  '<h2 class="mb-3">$49<small class="text-muted">/mo</small></h2>' +
                  '<ul class="list-unstyled mb-4"><li>Feature 1</li><li>Feature 2</li><li>Feature 3</li><li>Feature 4</li></ul>' +
                  '<a href="#" class="btn btn-primary">Choose Plan</a>' +
                  '</div></div></div>' +
                  '<div class="col-md-4 mb-3">' +
                  '<div class="card text-center border shadow-sm h-100">' +
                  '<div class="card-header bg-light"><h4 class="my-0">Enterprise</h4></div>' +
                  '<div class="card-body">' +
                  '<h2 class="mb-3">$99<small class="text-muted">/mo</small></h2>' +
                  '<ul class="list-unstyled mb-4"><li>All Features</li><li>Priority Support</li><li>Custom Solutions</li></ul>' +
                  '<a href="#" class="btn btn-outline-primary">Contact Us</a>' +
                  '</div></div></div></div>'
        },
        'accordion': {
            title: 'Accordion / FAQ',
            description: 'Bootstrap accordion for FAQs',
            html: '<div class="accordion mb-4" id="accordionExample">' +
                  '<div class="accordion-item">' +
                  '<h2 class="accordion-header" id="headingOne">' +
                  '<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">Question 1</button>' +
                  '</h2>' +
                  '<div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#accordionExample">' +
                  '<div class="accordion-body">Answer 1</div>' +
                  '</div></div>' +
                  '<div class="accordion-item">' +
                  '<h2 class="accordion-header" id="headingTwo">' +
                  '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">Question 2</button>' +
                  '</h2>' +
                  '<div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#accordionExample">' +
                  '<div class="accordion-body">Answer 2</div>' +
                  '</div></div></div>'
        }
    };
    
    var templateItems = [];
    for (var key in templates) {
        templateItems.push([templates[key].title + ' - ' + templates[key].description, key]);
    }
    
    return {
        title: 'Insert Bootstrap Template',
        minWidth: 500,
        minHeight: 300,
        contents: [
            {
                id: 'templates',
                label: 'Templates',
                elements: [
                    {
                        type: 'select',
                        id: 'template',
                        label: 'Choose Template',
                        items: templateItems,
                        'default': 'two-column-text',
                        onChange: function() {
                            var dialog = this.getDialog();
                            var templateKey = this.getValue();
                            var template = templates[templateKey];
                            
                            if (template) {
                                var previewElement = dialog.getContentElement('templates', 'preview');
                                if (previewElement) {
                                    previewElement.getElement().setHtml(
                                        '<div style="padding: 10px; border: 1px solid #ddd; background: #f9f9f9; max-height: 200px; overflow-y: auto;">' +
                                        '<strong>' + template.title + '</strong><br>' +
                                        '<small>' + template.description + '</small>' +
                                        '</div>'
                                    );
                                }
                            }
                        }
                    },
                    {
                        type: 'html',
                        id: 'preview',
                        html: '<div style="padding: 10px; border: 1px solid #ddd; background: #f9f9f9; margin-top: 10px;">' +
                              '<strong>Two Column Text</strong><br>' +
                              '<small>Two equal columns with text content</small>' +
                              '</div>'
                    }
                ]
            }
        ],
        onOk: function() {
            var dialog = this;
            var templateKey = dialog.getValueOf('templates', 'template');
            var template = templates[templateKey];
            
            if (template) {
                editor.insertHtml(template.html);
            }
        }
    };
});
