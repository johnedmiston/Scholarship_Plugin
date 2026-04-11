// This file is part of Moodle - http://moodle.org/

/**
 * JavaScript form support for availability_scholarship.
 *
 * @module moodle-availability_scholarship-form
 */
M.availability_scholarship = M.availability_scholarship || {};
M.availability_scholarship.form = Y.Object(M.core_availability.plugin);

/**
 * Initialises the condition form.
 */
M.availability_scholarship.form.initInner = function() {
    // No per-condition configuration is required.
};

/**
 * Creates the condition node shown in the availability editor.
 *
 * @return {Node} YUI node.
 */
M.availability_scholarship.form.getNode = function() {
    var html = '<span class="availability-group"><label>' +
        M.util.get_string('condition_description', 'availability_scholarship') +
        '</label></span>';
    return Y.Node.create(html);
};

/**
 * Fills the JSON value saved by the availability editor.
 *
 * @param {Object} value JSON value to save.
 */
M.availability_scholarship.form.fillValue = function(value) {
    value.type = 'scholarship';
};

/**
 * Adds validation errors to the condition UI.
 *
 * @return {Array} List of errors.
 */
M.availability_scholarship.form.fillErrors = function() {
    return [];
};
