YUI.add('moodle-availability_scholarship-form', function(Y, NAME) {

M.availability_scholarship = M.availability_scholarship || {};
M.availability_scholarship.form = Y.Object(M.core_availability.plugin);

M.availability_scholarship.form.initInner = function() {
    // No per-condition configuration is required.
};

M.availability_scholarship.form.getNode = function() {
    var html = '<span class="availability-group"><label>' +
        M.util.get_string('condition_description', 'availability_scholarship') +
        '</label></span>';
    return Y.Node.create(html);
};

M.availability_scholarship.form.fillValue = function(value) {
    value.type = 'scholarship';
};

M.availability_scholarship.form.fillErrors = function() {
    return [];
};

}, '@VERSION@', {"requires": ["base", "node", "moodle-core_availability-form"]});
