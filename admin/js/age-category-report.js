let residentRows = [];

$(document).ready(() => {
    const categorySelect = document.getElementById('ageReportCategory');
    const purokSelect = document.getElementById('ageReportPurok');
    const printButton = document.getElementById('printAgeReport');
    const content = document.getElementById('ageReportContent');

    if (!categorySelect || !purokSelect || !printButton || !content) {
        throw new Error('Age category report controls are missing from the loaded page.');
    }

    categorySelect.addEventListener('change', renderReport);
    purokSelect.addEventListener('change', renderReport);
    printButton.addEventListener('click', printReportTable);
    content.addEventListener('click', showResidentInformation);
    loadReport();
});

async function showResidentInformation(event) {
    const button = event.target.closest('.view-resident-info');
    if (!button) return;

    button.disabled = true;
    try {
        const body = new URLSearchParams({
            get_records_person: 'true',
            person_unique_id: button.dataset.personId
        });
        const response = await fetch('inputConfig.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body
        });
        const result = await response.json();

        if (!response.ok || result.status !== 200 || !result.data?.[0]) {
            throw new Error(result.message || 'Unable to load this resident’s personal information.');
        }

        displayResidentInformation(result.data[0]);
    } catch (error) {
        console.error('[AgeCategoryReport] Failed to load resident information:', error);
        Swal.fire({
            icon: 'error',
            title: 'Unable to load personal information',
            text: error.message
        });
    } finally {
        button.disabled = false;
    }
}

async function loadReport() {
    const content = document.getElementById('ageReportContent');
    content.innerHTML = '<div class="py-4 text-center text-muted">Loading report...</div>';

    try {
        const headers = { 'X-Requested-With': 'XMLHttpRequest' };
        const [reportResponse, purokResponse] = await Promise.all([
            fetch('inputConfig.php?getAgePurokReport=true', { headers, cache: 'no-cache' }),
            fetch('inputConfig.php?getAllPurokSitioList=true', { headers, cache: 'no-cache' })
        ]);
        const [result, purokResult] = await Promise.all([
            reportResponse.json(),
            purokResponse.json()
        ]);

        if (!reportResponse.ok || result.status !== 200 || !Array.isArray(result.data)) {
            throw new Error(result.message || 'Unable to load the age category report.');
        }
        if (!purokResponse.ok || purokResult.status !== 200 || !Array.isArray(purokResult.data)) {
            throw new Error(purokResult.message || 'Unable to load Purok options from the database.');
        }

        residentRows = result.data;
        populatePurokFilter(purokResult.data);
        renderReport();
    } catch (error) {
        content.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(error.message)}</div>`;
        console.error('[AgeCategoryReport] Failed to load report:', error);
    }
}

function renderReport() {
    const content = document.getElementById('ageReportContent');
    const selectedCategory = document.getElementById('ageReportCategory').value;
    const selectedPurok = document.getElementById('ageReportPurok').value;
    const filteredRows = residentRows.filter(row => {
        const matchesCategory = selectedCategory === 'all' || String(row.category_id) === selectedCategory;
        const purokKey = row.purok_sitio_id == null ? 'unassigned' : String(row.purok_sitio_id);
        const matchesPurok = selectedPurok === 'all' || purokKey === selectedPurok;
        return matchesCategory && matchesPurok;
    });

    if (filteredRows.length === 0) {
        content.innerHTML = '<div class="py-4 text-center text-muted">No residents found for the selected filters.</div>';
        return;
    }

    content.innerHTML = `
        <div class="table-responsive">
            <table id="ageReportTable" class="table table-sm table-striped table-bordered">
                <thead>
                    <tr>
                        <th scope="col">Household No.</th>
                        <th scope="col">Full Name</th>
                        <th scope="col">Purok</th>
                        <th scope="col">Category of Age</th>
                    </tr>
                </thead>
                <tbody>${filteredRows.map(resident => `
                    <tr>
                        <td>${escapeHtml(resident.household_number || 'Not assigned')}</td>
                        <td>
                            <button type="button" class="btn btn-link p-0 text-start view-resident-info"
                                data-person-id="${escapeHtml(resident.person_unique_id)}"
                                aria-label="View personal information for ${escapeHtml(resident.full_name)}">
                                ${escapeHtml(resident.full_name)}
                            </button>
                        </td>
                        <td>${escapeHtml(resident.purok_sitio_name)}</td>
                        <td>${escapeHtml(resident.age_category)}</td>
                    </tr>`).join('')}
                </tbody>
            </table>
        </div>`;
}

function populatePurokFilter(puroks) {
    const select = document.getElementById('ageReportPurok');
    const selectedValue = select.value;
    select.innerHTML = '<option value="all">All puroks</option>' +
        puroks
            .sort((a, b) => String(a.purok_sitio_name).localeCompare(String(b.purok_sitio_name)))
            .map(purok => `<option value="${escapeHtml(purok.purok_sitio_id)}">${escapeHtml(purok.purok_sitio_name)}</option>`)
            .join('');
    select.value = puroks.some(purok => String(purok.purok_sitio_id) === selectedValue)
        ? selectedValue
        : 'all';
}

function displayResidentInformation(person) {
    const fields = [
        ['PhilSys Card No.', person.phil_sys_id],
        ['Last Name', person.last_name],
        ['First Name', person.first_name],
        ['Middle Name', person.middle_name],
        ['Suffix', person.suffix],
        ['Birth Date', person.birdthdate],
        ['Birth Place', person.birth_place],
        ['Sex', person.sex],
        ['Civil Status', person.civil_status],
        ['Religion', person.religion],
        ['Residential Address', person.residential_address],
        ['Citizenship', person.citizenship],
        ['Profession/Occupation', person.profession],
        ['Contact No.', person.contact_no],
        ['Email Address', person.email_address],
        ['Highest Educational Attainment', person.highest_attainment_education],
        ['Educational Attainment Details', person.highest_attainment_education_specific],
        ['Type of Disability', person.type_of_disability],
        ['Disability Details', person.type_of_disability_others]
    ];
    const information = fields.map(([label, value]) => `
        <tr>
            <th scope="row" class="text-start">${escapeHtml(label)}</th>
            <td class="text-start">${escapeHtml(value || 'N/A')}</td>
        </tr>`).join('');

    Swal.fire({
        title: 'Personal Information',
        html: `<div class="table-responsive">
            <table class="table table-sm table-bordered mb-0"><tbody>${information}</tbody></table>
        </div>`,
        width: 800,
        confirmButtonText: 'Close'
    });
}

function printReportTable() {
    const table = document.getElementById('ageReportTable');
    if (!table) {
        window.alert('There are no report records to print.');
        return;
    }

    const printWindow = window.open('', '_blank');
    if (!printWindow) {
        window.alert('Allow pop-ups to print the report.');
        return;
    }

    printWindow.document.open();
    printWindow.document.write(`<!doctype html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Age Category Report</title>
            <style>
                body { color: #212529; font: 12px Arial, sans-serif; }
                h1 { margin-bottom: 16px; font-size: 20px; }
                table { width: 100%; border-collapse: collapse; }
                th, td { padding: 6px; border: 1px solid #555; text-align: left; }
                thead { display: table-header-group; }
                tr { break-inside: avoid; }
                .view-resident-info { padding: 0; border: 0; color: inherit; background: transparent; font: inherit; text-align: left; }
            </style>
        </head>
        <body>
            <h1>Age Category Report</h1>
            ${table.outerHTML}
            <script>window.addEventListener('load', function () { window.focus(); window.print(); });<\/script>
        </body>
        </html>`);
    printWindow.document.close();
}
