<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SGA-24 | Sistema de Servicio Adicional</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="#PATH#js/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<style>
    :root {
        --sga-navy: #0f172a;
        --sga-slate: #1e293b;
        --sga-accent: #2563eb;
        --sga-extra-bg: #fef3c7;
        --sga-extra-bd: #f59e0b;
        --sga-hueco-bg: #fee2e2;
        --sga-hueco-bd: #ef4444;
    }
    body {
        background-color: #f1f5f9;
        color: #0f172a;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    }
    .sga-navbar {
        background-color: var(--sga-navy);
        border-bottom: 3px solid #f59e0b;
    }
    .sga-navbar .nav-link {
        color: rgba(255, 255, 255, 0.8);
        font-weight: 500;
        border-radius: 6px;
        padding: 0.45rem 0.85rem;
    }
    .sga-navbar .nav-link:hover,
    .sga-navbar .nav-link.active {
        color: #ffffff;
        background-color: rgba(255, 255, 255, 0.14);
    }
    .sga-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .badge-extra {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
        font-weight: 700;
        font-size: 0.7rem;
    }
    .slot-extra {
        background-color: #fffbeb !important;
    }
    .slot-hueco {
        background-color: #fef2f2 !important;
    }
    .slot-bloqueado {
        box-shadow: inset 3px 0 0 #2563eb;
    }
</style>
