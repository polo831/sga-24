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
        --sga-extra-bg: #fffbeb;
        --sga-extra-bd: #f59e0b;
        --sga-hueco-bg: #fef2f2;
        --sga-hueco-bd: #ef4444;
        --sga-m-bg: #e0f2fe;
        --sga-m-fg: #0369a1;
        --sga-m-bd: #7dd3fc;
        --sga-t-bg: #f0fdfa;
        --sga-t-fg: #0f766e;
        --sga-t-bd: #5eead4;
        --sga-n-bg: #eef2ff;
        --sga-n-fg: #3730a3;
        --sga-n-bd: #a5b4fc;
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
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
    }
    .badge-extra {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
        font-weight: 700;
        font-size: 0.68rem;
        letter-spacing: 0.02em;
    }
    .badge-hueco {
        background-color: #fee2e2;
        color: #b91c1c;
        border: 1px solid #f87171;
        font-weight: 700;
        font-size: 0.68rem;
        letter-spacing: 0.02em;
    }
    .turno-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.7rem;
        line-height: 1;
        padding: 0.24rem 0.48rem;
        border-radius: 999px;
        border: 1px solid transparent;
    }
    .turno-pill-M {
        background-color: var(--sga-m-bg);
        color: var(--sga-m-fg);
        border-color: var(--sga-m-bd);
    }
    .turno-pill-T {
        background-color: var(--sga-t-bg);
        color: var(--sga-t-fg);
        border-color: var(--sga-t-bd);
    }
    .turno-pill-N {
        background-color: var(--sga-n-bg);
        color: var(--sga-n-fg);
        border-color: var(--sga-n-bd);
    }
    .slot-extra {
        background-color: var(--sga-extra-bg) !important;
    }
    .slot-hueco {
        background-color: var(--sga-hueco-bg) !important;
    }
    .slot-bloqueado {
        box-shadow: inset 4px 0 0 #2563eb;
    }
</style>
