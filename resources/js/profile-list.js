import $ from 'jquery';
import { callApi, errorMessage, showMessage } from './api';
import { countryName } from './helpers';

let page = Number(new URLSearchParams(location.search).get('page')) || 1;

function loadProfiles() {
    callApi('GET', `/profiles?page=${page}`)
        .done(({ data, meta }) => {
            // Deleting the only profile on the last page leaves that page empty.
            if (page > meta.last_page) {
                page = meta.last_page;
                loadProfiles();

                return;
            }

            $('#profiles').empty().append(data.map(buildRow));
            $('#list-status').text('No profiles here yet.').prop('hidden', data.length > 0);
            showPages(meta);
        })
        .fail((xhr) => {
            $('#list-status').text('The profiles could not be loaded.');
            showMessage(errorMessage(xhr), true);
        });
}

/**
 * Values go in with .text(), never .html(), so a name containing HTML
 * is shown as text and cannot run as a script.
 */
function buildRow(profile) {
    const $row = $($('#profile-row').prop('content')).find('tr').clone();
    const name = `${profile.first_name} ${profile.last_name}`;
    const show = (field, text) => $row.find(`[data-field="${field}"]`).text(text);

    show('name', name);
    show('email', profile.email);
    show('phone', profile.phone);
    show('birthday', profile.birthday);
    show('age', profile.age);
    show('gender', profile.gender.replaceAll('_', ' '));
    show('nationality', countryName(profile.nationality));

    if (profile.profile_picture_url) {
        $row.find('[data-picture]').attr('src', profile.profile_picture_url).prop('hidden', false);
        $row.find('[data-initials]').remove();
    } else {
        $row.find('[data-initials]').text([...profile.first_name][0] + [...profile.last_name][0]);
    }

    $row.find('[data-edit]').attr({ href: `/profiles/${profile.id}/edit`, 'aria-label': `Edit ${name}` });
    $row.find('[data-delete]')
        .attr('aria-label', `Delete ${name}`)
        .on('click', () => confirmDelete(profile.id, name));

    return $row;
}

/** Ask first, and delete only if the user clicks Delete. */
function confirmDelete(id, name) {
    const dialog = $('#delete-dialog')[0];

    $('#delete-name').text(name);
    dialog.returnValue = ''; // Esc closes the dialog without changing the last answer

    $(dialog).one('close', () => {
        if (dialog.returnValue === 'delete') {
            deleteProfile(id);
        }
    });

    dialog.showModal();
}

function deleteProfile(id) {
    callApi('DELETE', `/profiles/${id}`)
        .done((response) => {
            showMessage(response.message);
            loadProfiles();
        })
        .fail((xhr) => showMessage(errorMessage(xhr), true));
}

function showPages({ current_page: current, last_page: last }) {
    $('#pages').prop('hidden', last === 1);
    $('#page-number').text(`Page ${current} of ${last}`);
    $('#previous-page').attr('href', `?page=${current - 1}`).prop('hidden', current === 1);
    $('#next-page').attr('href', `?page=${current + 1}`).prop('hidden', current === last);
}

// The form leaves its "Profile created." message here before coming back to the list.
const savedMessage = sessionStorage.getItem('message');

if (savedMessage) {
    sessionStorage.removeItem('message');
    showMessage(savedMessage);
}

loadProfiles();
