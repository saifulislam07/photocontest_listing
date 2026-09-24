<style>
    .admin-page-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .admin-table-actions {
        display: inline-flex;
        align-items: stretch;
        justify-content: flex-end;
        gap: .25rem;
        flex-wrap: wrap;
    }

    .admin-table-actions form {
        margin: 0;
    }

    /* Side by side on wide screens; the table scrolls sideways on phones. */
    @media (min-width: 992px) {
        .admin-table-actions {
            flex-wrap: nowrap;
        }
    }

    .admin-bulk-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }

    .admin-row-check {
        width: 1%;
    }

    .admin-kpi-card {
        border: 0;
        border-radius: .5rem;
        box-shadow: 0 .25rem 1rem rgba(15, 23, 42, .08);
        overflow: hidden;
    }

    .admin-kpi-card .card-body {
        align-items: center;
        display: flex;
        gap: 1rem;
        min-height: 122px;
    }

    .admin-kpi-icon {
        align-items: center;
        border-radius: .5rem;
        color: #fff;
        display: inline-flex;
        flex: 0 0 48px;
        height: 48px;
        justify-content: center;
        width: 48px;
    }

    .admin-kpi-value {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.1;
        margin: 0;
    }

    .admin-kpi-label {
        color: #6c757d;
        font-size: .875rem;
        margin: .15rem 0 0;
    }

    .admin-dashboard-list {
        display: grid;
        gap: .75rem;
    }

    .admin-dashboard-list-item {
        align-items: center;
        border-bottom: 1px solid #f1f3f5;
        display: flex;
        gap: .75rem;
        justify-content: space-between;
        padding-bottom: .75rem;
    }

    .admin-dashboard-list-item:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .admin-progress-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: .35rem;
    }

    .admin-pagination-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    @media (max-width: 576px) {
        .admin-page-heading {
            align-items: stretch;
            flex-direction: column;
        }

        .admin-page-heading .btn,
        .admin-filter-actions .btn,
        .admin-table-actions,
        .admin-table-actions .btn,
        .admin-table-actions form,
        .admin-bulk-actions .btn {
            width: 100%;
        }

        .admin-filter-actions {
            display: grid;
            gap: .5rem;
        }

        .admin-bulk-actions {
            align-items: stretch;
            flex-direction: column;
        }

        .admin-pagination-footer {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
