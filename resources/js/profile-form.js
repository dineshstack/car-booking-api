import $ from 'jquery';
import { callApi, errorMessage, showMessage } from './api';
import { calculateAge, countryName } from './helpers';

const $form = $('#profile-form');
const id = $form.data('id'); // empty when adding a profile

function showCountryNames() {
    const $select = $('#nationality');
    const $options = $select.find('option[value!=""]');

    $options.each((index, option) => $(option).text(countryName(option.value)));
    $select.append($options.get().sort((a, b) => a.text.localeCompare(b.text)));
}

function fillAge() {
    const birthday = $('#birthday').val();

    $('#age').val(birthday ? calculateAge(birthday) : '');
}

function showPicture(url) {
    $('#picture-preview').attr('src', url).prop('hidden', !url);
}

function loadProfile() {
    callApi('GET', `/profiles/${id}`)
        .done(({ data }) => {
            for (const field of ['first_name', 'last_name', 'email', 'phone', 'birthday', 'gender', 'nationality']) {
                $(`#${field}`).val(data[field]);
            }

            // Not data.age: the saved age is out of date if there was a birthday since the last save.
            fillAge();

            if (data.profile_picture_url) {
                showPicture(data.profile_picture_url);
                $('#remove-picture-option').prop('hidden', false);
            }
        })
        .fail((xhr) => {
            $form.prop('hidden', true);
            showMessage(errorMessage(xhr), true);
        });
}

function readForm() {
    const formData = new FormData($form[0]);

    // An empty picture means "remove it" to the API, so only send one when the user asked for that.
    if ($('#remove-picture').prop('checked')) {
        formData.set('profile_picture', '');
    } else if ($('#profile_picture')[0].files.length === 0) {
        formData.delete('profile_picture');
    }

    if (!formData.get('user_id')) {
        formData.delete('user_id');
    }

    return formData;
}

/** Put each message from the API under its own field. */
function showFieldErrors(errors = {}) {
    $('[data-error]').text('');
    $form.find('[name]').removeAttr('aria-invalid');

    for (const [field, messages] of Object.entries(errors)) {
        $(`[data-error="${field}"]`).text(messages[0]);
        $(`#${field}`).attr('aria-invalid', 'true');
    }

    $form.find('[aria-invalid]').first().trigger('focus');
}

function saveProfile(event) {
    event.preventDefault();
    showFieldErrors();

    const $button = $form.find('[type="submit"]').prop('disabled', true).text('Saving…');
    const request = id ? callApi('PATCH', `/profiles/${id}`, readForm()) : callApi('POST', '/profiles', readForm());

    request
        .done((response) => {
            sessionStorage.setItem('message', response.message);
            location.assign('/profiles');
        })
        .fail((xhr) => {
            $button.prop('disabled', false).text('Save');

            if (xhr.status === 422) {
                showMessage('Please fix the fields marked below.', true);
                showFieldErrors(xhr.responseJSON.errors);
            } else {
                showMessage(errorMessage(xhr), true);
            }
        });
}

$('#birthday').on('change', fillAge);
$('#profile_picture').on('change', (event) => {
    const [file] = event.target.files;

    if (file) {
        showPicture(URL.createObjectURL(file));
        $('#remove-picture').prop('checked', false);
    }
});
$form.on('submit', saveProfile);

showCountryNames();

if (id) {
    loadProfile();
}
