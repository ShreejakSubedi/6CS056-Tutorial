const searchForm = document.querySelector('#task-search-form');
const searchInput = document.querySelector('#task-search');
const resultsContainer = document.querySelector('#task-results');
const resultsStatus = document.querySelector('#task-results-status');
const deleteModal = document.querySelector('#task-delete-modal');
const modalContent = document.querySelector('#task-delete-modal-content');
const modalStatus = document.querySelector('#task-delete-modal-status');
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

if (searchForm && searchInput && resultsContainer && resultsStatus && deleteModal && modalContent && modalStatus) {
    let activeResultsController = null;
    let searchDebounce = null;

    function removeNativeDeleteConfirmations(container) {
        container.querySelectorAll('form[data-delete-url]').forEach((form) => {
            form.removeAttribute('onsubmit');
        });
    }

    async function loadResults(url) {
        if (activeResultsController) {
            activeResultsController.abort();
        }

        const controller = new AbortController();
        activeResultsController = controller;
        resultsContainer.setAttribute('aria-busy', 'true');
        resultsStatus.textContent = 'Loading tasks.';

        try {
            let requestUrl = new URL(url, window.location.href);
            let resultsMarkup;

            while (true) {
                const response = await fetch(requestUrl, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(`Task results request failed with status ${response.status}.`);
                }

                const html = await response.text();
                const documentFromResponse = new DOMParser().parseFromString(html, 'text/html');
                resultsMarkup = documentFromResponse.querySelector('#task-results');

                if (!resultsMarkup) {
                    throw new Error('Task results response did not contain the expected results fragment.');
                }

                const pagination = resultsMarkup.querySelector('[data-task-pagination]');
                const currentPage = Number(pagination?.dataset.currentPage);
                const lastPage = Number(pagination?.dataset.lastPage);

                if (currentPage > lastPage && lastPage > 0) {
                    requestUrl.searchParams.set('page', String(lastPage));
                    continue;
                }

                break;
            }

            resultsContainer.innerHTML = resultsMarkup.innerHTML;
            removeNativeDeleteConfirmations(resultsContainer);
            window.history.replaceState({}, '', requestUrl);
            resultsStatus.textContent = 'Tasks updated.';
            return true;
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Unable to update task results.', error);
                resultsStatus.textContent = 'Unable to load tasks. Please try again.';
            }

            return false;
        } finally {
            if (activeResultsController === controller) {
                activeResultsController = null;
                resultsContainer.setAttribute('aria-busy', 'false');
            }
        }
    }

    function searchUrl() {
        const url = new URL(searchForm.action, window.location.href);
        const searchTerm = searchInput.value.trim();

        url.searchParams.delete('page');
        if (searchTerm) {
            url.searchParams.set('search', searchTerm);
        } else {
            url.searchParams.delete('search');
        }

        return url;
    }

    async function openDeleteModal(url) {
        modalContent.replaceChildren();
        modalStatus.textContent = 'Loading confirmation.';
        deleteModal.showModal();

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(`Delete confirmation request failed with status ${response.status}.`);
            }

            const html = await response.text();
            const documentFromResponse = new DOMParser().parseFromString(html, 'text/html');
            const fragment = document.createDocumentFragment();

            Array.from(documentFromResponse.body.childNodes).forEach((node) => {
                fragment.append(document.importNode(node, true));
            });

            modalContent.replaceChildren(fragment);
            modalStatus.textContent = '';
        } catch (error) {
            console.error('Unable to load task deletion confirmation.', error);
            modalStatus.textContent = 'Unable to load the confirmation. Please close this dialog and try again.';
        }
    }

    removeNativeDeleteConfirmations(resultsContainer);

    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();
        window.clearTimeout(searchDebounce);
        loadResults(searchUrl());
    });

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchDebounce);
        if (activeResultsController) {
            activeResultsController.abort();
        }

        resultsStatus.textContent = 'Waiting to search.';
        searchDebounce = window.setTimeout(() => loadResults(searchUrl()), 300);
    });

    resultsContainer.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const pagination = event.target.closest('[data-task-pagination]');
        const link = event.target.closest('a');

        if (pagination && link && !event.ctrlKey && !event.metaKey && !event.shiftKey && event.button === 0) {
            event.preventDefault();
            loadResults(link.href);
        }
    });

    resultsContainer.addEventListener('submit', (event) => {
        const form = event.target;

        if (form instanceof HTMLFormElement && form.dataset.deleteUrl) {
            event.preventDefault();
            openDeleteModal(form.dataset.deleteUrl);
        }
    });

    deleteModal.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('[data-modal-close]')) {
            deleteModal.close();
        }
    });

    deleteModal.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm-delete]')) {
            return;
        }

        event.preventDefault();
        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        modalStatus.textContent = 'Deleting task.';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            if (!response.ok) {
                throw new Error(`Task deletion request failed with status ${response.status}.`);
            }

            const result = await response.json();
            deleteModal.close();
            const resultsUpdated = await loadResults(window.location.href);
            resultsStatus.textContent = resultsUpdated
                ? result.message
                : 'Task deleted, but the task list could not be refreshed.';
        } catch (error) {
            console.error('Unable to delete task.', error);
            modalStatus.textContent = 'Unable to delete this task. Please try again.';
        } finally {
            if (submitButton.isConnected) {
                submitButton.disabled = false;
            }
        }
    });

    deleteModal.addEventListener('close', () => {
        modalContent.replaceChildren();
        modalStatus.textContent = '';
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        searchInput.value = url.searchParams.get('search') ?? '';
        loadResults(url);
    });
}
