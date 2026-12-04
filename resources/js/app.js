import './bootstrap';
import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Alpine = Alpine;
Alpine.start();

const alertTheme = {
    background: '#0f172a',
    color: '#f1f5f9',
    confirmButtonColor: '#4f46e5',
    cancelButtonColor: '#475569',
};

const toast = Swal.mixin({
    ...alertTheme,
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
});

function showFlashAlerts() {
    document.querySelectorAll('[data-swal-type]').forEach((element) => {
        const message = element.textContent.trim();

        if (message) {
            Swal.fire({
                ...alertTheme,
                icon: element.dataset.swalType,
                title: element.dataset.swalType === 'success' ? 'Listo' : 'Atención',
                text: message,
            });
        }

        element.remove();
    });
}

function filterAvailableProducts() {
    const categorySelect = document.getElementById('rental-category');
    const productSelect = document.getElementById('rental-product');

    if (!categorySelect || !productSelect) {
        return;
    }

    const category = categorySelect.value;
    const selectedOption = productSelect.selectedOptions[0];
    let hasProducts = false;

    Array.from(productSelect.options).forEach((option, index) => {
        if (index === 0) {
            return;
        }

        option.hidden = option.dataset.category !== category;
        hasProducts = hasProducts || !option.hidden;
    });

    if (selectedOption && selectedOption.value && selectedOption.dataset.category !== category) {
        productSelect.value = '';
    }

    productSelect.disabled = !category || !hasProducts;
    productSelect.options[0].textContent = !category
        ? 'Primero selecciona una categoría'
        : hasProducts
            ? 'Selecciona un artículo disponible'
            : 'No hay artículos disponibles en esta categoría';
}

function readRentalStatuses(root) {
    return new Map(
        Array.from(root.querySelectorAll('[data-rental-id][data-rental-status]'))
            .map((rental) => [rental.dataset.rentalId, {
                status: rental.dataset.rentalStatus,
                product: rental.dataset.rentalProduct,
            }]),
    );
}

function replaceRegion(root, nextRoot, id) {
    const currentRegion = root.querySelector(`#${id}`);
    const nextRegion = nextRoot.querySelector(`#${id}`);

    if (
        !currentRegion
        || !nextRegion
        || currentRegion.innerHTML === nextRegion.innerHTML
        || (id === 'admin-inventory-region' && currentRegion.contains(document.activeElement))
    ) {
        return;
    }

    currentRegion.replaceWith(nextRegion);
}

function synchronizeProductOptions(root, nextRoot) {
    const currentSelect = root.querySelector('#rental-product');
    const nextSelect = nextRoot.querySelector('#rental-product');

    if (!currentSelect || !nextSelect || currentSelect === document.activeElement) {
        return;
    }

    if (currentSelect.innerHTML !== nextSelect.innerHTML) {
        const selectedProduct = currentSelect.value;

        if (Array.from(nextSelect.options).some((option) => option.value === selectedProduct)) {
            nextSelect.value = selectedProduct;
        }

        currentSelect.replaceWith(nextSelect);
    }
}

let refreshing = false;
let pollingFailureShown = false;

async function refreshDashboard(showUpdates = true) {
    const currentRoot = document.querySelector('main[data-live-dashboard]');

    if (!currentRoot || refreshing) {
        return;
    }

    refreshing = true;

    try {
        const response = await fetch(window.location.href, {
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) {
            throw new Error(`No se pudo actualizar el panel (HTTP ${response.status}).`);
        }

        const html = await response.text();
        const nextDocument = new DOMParser().parseFromString(html, 'text/html');
        const nextRoot = nextDocument.querySelector('main[data-live-dashboard]');

        if (!nextRoot || nextRoot.dataset.liveDashboard !== currentRoot.dataset.liveDashboard) {
            throw new Error('La respuesta del servidor no contiene el panel esperado.');
        }

        const previousStatuses = readRentalStatuses(currentRoot);
        const nextStatuses = readRentalStatuses(nextRoot);
        const previousPending = new Set(
            Array.from(currentRoot.querySelectorAll('#admin-pending-region [data-rental-id]'))
                .map((rental) => rental.dataset.rentalId),
        );
        const newPending = Array.from(nextRoot.querySelectorAll('#admin-pending-region [data-rental-id]'))
            .filter((rental) => !previousPending.has(rental.dataset.rentalId));

        const regionIds = currentRoot.dataset.liveDashboard === 'admin'
            ? ['admin-summary-region', 'admin-pending-region', 'admin-history-region', 'admin-inventory-region']
            : ['client-rentals-region'];

        regionIds.forEach((id) => replaceRegion(currentRoot, nextRoot, id));
        synchronizeProductOptions(currentRoot, nextRoot);
        filterAvailableProducts();

        if (showUpdates && currentRoot.dataset.liveDashboard === 'client') {
            const changes = [];

            nextStatuses.forEach((rental, id) => {
                const previous = previousStatuses.get(id);

                if (previous && previous.status !== rental.status) {
                    const statusNames = {
                        aprobado: 'aprobada',
                        rechazado: 'rechazada',
                        finalizado: 'finalizada',
                    };
                    changes.push(`${rental.product}: solicitud ${statusNames[rental.status] || rental.status}.`);
                }
            });

            if (changes.length) {
                const hasRejection = changes.some((change) => change.includes('rechazada'));
                Swal.fire({
                    ...alertTheme,
                    icon: hasRejection ? 'error' : 'success',
                    title: 'Actualización de tu solicitud',
                    text: changes.join('\n'),
                });
            }
        }

        if (showUpdates && newPending.length) {
            const products = newPending.map((rental) => rental.dataset.rentalProduct).join(', ');
            toast.fire({
                icon: 'info',
                title: newPending.length === 1 ? 'Nueva solicitud de alquiler' : 'Nuevas solicitudes de alquiler',
                text: products,
            });
        }

        pollingFailureShown = false;
    } finally {
        refreshing = false;
    }
}

async function submitAsyncForm(form) {
    const confirmation = form.dataset.confirm;

    if (confirmation) {
        const result = await Swal.fire({
            ...alertTheme,
            icon: 'warning',
            title: '¿Estás seguro?',
            text: confirmation,
            showCancelButton: true,
            confirmButtonText: 'Continuar',
            cancelButtonText: 'Cancelar',
        });

        if (!result.isConfirmed) {
            return;
        }
    }

    const submitButton = form.querySelector('[type="submit"]');
    if (submitButton) {
        submitButton.disabled = true;
    }

    let succeeded = false;

    try {
        const response = await fetch(form.action, {
            method: form.method.toUpperCase(),
            body: new FormData(form),
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error('El servidor devolvió una respuesta inesperada.');
        }

        const data = await response.json();

        if (!response.ok) {
            const validationError = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(validationError || data.message || 'No se pudo completar la operación.');
        }

        succeeded = true;
        toast.fire({ icon: 'success', title: data.message || 'Operación completada.' });

        if (form.id === 'rental-request-form' || form.closest('#admin-inventory-region')) {
            form.reset();
            filterAvailableProducts();

            if (submitButton) {
                submitButton.blur();
            }
        }
    } catch (error) {
        Swal.fire({
            ...alertTheme,
            icon: 'error',
            title: 'No se pudo completar',
            text: error.message,
        });
    } finally {
        if (submitButton && submitButton.isConnected) {
            submitButton.disabled = false;
        }
    }

    if (succeeded) {
        refreshDashboard(false).catch(showPollingError);
    }
}

function showPollingError(error) {
    if (pollingFailureShown) {
        return;
    }

    pollingFailureShown = true;
    console.error(error);
    toast.fire({
        icon: 'error',
        title: 'Sin conexión con el panel',
        text: 'Se intentará actualizar de nuevo automáticamente.',
    });
}

showFlashAlerts();
filterAvailableProducts();

document.addEventListener('change', (event) => {
    if (event.target.id === 'rental-category') {
        filterAvailableProducts();
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-async-form]');

    if (!form) {
        return;
    }

    event.preventDefault();
    submitAsyncForm(form);
});

async function pollDashboard() {
    try {
        await refreshDashboard();
        pollingFailureShown = false;
    } catch (error) {
        showPollingError(error);
    } finally {
        window.setTimeout(pollDashboard, 5000);
    }
}

if (document.querySelector('main[data-live-dashboard]')) {
    window.setTimeout(pollDashboard, 5000);
}
