import $ from 'jquery';

// Every $.ajax call from these pages gets these headers.
$.ajaxSetup({
    headers: {
        Accept: 'application/json',
        Authorization: `Bearer ${window.API_TOKEN}`,
    },
});

/**
 * Call the API, for example: callApi('GET', '/profiles/1')
 *
 * To save something, pass a FormData. It is the only kind of data that can carry a file.
 */
export function callApi(method, path, formData = null) {
    return $.ajax({
        url: `/api/v1${path}`,
        method,
        data: formData,
        // Send the FormData as it is, and let the browser set the Content-Type.
        processData: false,
        contentType: false,
    });
}

/** The message to show when a call fails. */
export function errorMessage(xhr) {
    if (xhr.status === 401) {
        return 'The API token is missing or wrong. Set API_TOKEN in .env and reload the page.';
    }

    return xhr.responseJSON?.message ?? 'The server could not be reached. Please try again.';
}

/** Show a message at the top of the page. */
export function showMessage(text, isError = false) {
    $('#message')
        .text(text)
        .toggleClass('border-red-200 bg-red-50 text-red-800', isError)
        .toggleClass('border-teal-200 bg-teal-50 text-teal-900', !isError)
        .prop('hidden', false);
}
