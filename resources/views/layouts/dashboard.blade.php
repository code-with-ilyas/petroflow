<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $headTenantId = auth()->check() ? auth()->user()->tenant_id : null;
        $softwareName = \App\Models\SiteSetting::softwareName($headTenantId);
        $faviconUrl = \App\Models\SiteSetting::faviconUrl($headTenantId);
    @endphp
    <title>@yield('title', 'Dashboard — ' . $softwareName)</title>
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    {{-- Phase 4: local assets — software works without internet --}}
    <link href="{{ asset('vendor/fonts/plus-jakarta-sans.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/tailwind/tailwind.js') }}"></script>
    @php
        $dashTheme = \App\Models\SiteSetting::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->where('key', 'like', 'theme_%')
            ->pluck('value', 'key')
            ->all();

        $tp = $dashTheme['theme_primary'] ?? '#0b2545';
        $tpd = $dashTheme['theme_primary_dark'] ?? '#081c36';
        $tpl = $dashTheme['theme_primary_light'] ?? '#10345e';
        $ta = $dashTheme['theme_accent'] ?? '#00a859';
        $tah = $dashTheme['theme_accent_hover'] ?? '#00914d';
        $ts = $dashTheme['theme_surface'] ?? '#f4f7fa';
        $tc = $dashTheme['theme_card'] ?? '#ffffff';
        $tth = $dashTheme['theme_table_header'] ?? '#f8fafc';
        $tt = $dashTheme['theme_text'] ?? '#0f2942';
    @endphp
    <style>
        :root {
            --theme-primary: {{ $tp }};
            --theme-primary-dark: {{ $tpd }};
            --theme-primary-light: {{ $tpl }};
            --theme-accent: {{ $ta }};
            --theme-accent-hover: {{ $tah }};
            --theme-surface: {{ $ts }};
            --theme-card: {{ $tc }};
            --theme-table-header: {{ $tth }};
            --theme-text: {{ $tt }};
        }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; background-color: var(--theme-surface); color: var(--theme-text); }
        /* Sidebar: scroll works, scroll line/mark hidden */
        .sidebar-scroll { scrollbar-width: none; -ms-overflow-style: none; }
        .sidebar-scroll::-webkit-scrollbar { display: none; width: 0; height: 0; }
        .card-shadow { box-shadow: 0 4px 20px rgba(11, 37, 69, 0.06); background-color: var(--theme-card); }
        table thead tr { background-color: var(--theme-table-header); }
        table thead th { padding-top: 0.5rem; padding-bottom: 0.5rem; }

        /* Pro action buttons: one line everywhere, consistent size/colours */
        .action-row { display:flex; flex-wrap:nowrap; align-items:center; gap:.375rem; white-space:nowrap; }
        .action-row form { flex:none; margin:0; }
        .action-row details { position:relative; flex:none; }
        .action-row details > form { position:absolute; top:calc(100% + .375rem); left:0; z-index:30; background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; box-shadow:0 12px 32px rgba(11,37,69,.18); padding:.75rem; }
        .btn-action { display:inline-flex; align-items:center; justify-content:center; gap:.3rem; flex:none; white-space:nowrap; padding:.32rem .65rem; border-radius:.55rem; font-size:.72rem; line-height:1.15; font-weight:700; cursor:pointer; border:1px solid transparent; text-decoration:none; transition:filter .12s ease, background .12s ease; }
        .btn-action:hover { filter:brightness(.96); }
        .btn-action::before { font-size:.78rem; line-height:1; }
        .btn-edit { background:var(--theme-primary); color:#fff; } .btn-edit::before{content:"\270E";}
        .btn-update,.btn-save,.btn-approve,.btn-pay { background:var(--theme-accent); color:#fff; } .btn-update::before,.btn-save::before{content:"\2713";} .btn-approve::before{content:"\2713";} .btn-pay::before{content:"Rs";font-size:.62rem;}
        .btn-deactivate,.btn-suspend { background:#fef3c7; color:#92400e; border-color:#fde68a; } .btn-deactivate::before,.btn-suspend::before{content:"\2298";}
        .btn-reactivate,.btn-activate { background:#ecfdf5; color:#047857; border-color:#a7f3d0; } .btn-reactivate::before,.btn-activate::before{content:"\25B6";font-size:.6rem;}
        .btn-delete,.btn-reverse { background:#fff; color:#b91c1c; border-color:#fecaca; } .btn-delete::before{content:"\2715";} .btn-reverse::before{content:"\21A9";}
        .btn-print,.btn-view,.btn-email,.btn-neutral { background:#eef2f7; color:var(--theme-primary); border-color:#dbe4ef; } .btn-print::before{content:"\2399";} .btn-email::before{content:"\2709";}
        td .action-row { justify-content:flex-end; }
        /* Mobile: whole software usable on phones, desktop unchanged */
        @media (max-width: 1023px) {
            main { padding: 1rem !important; }
            header { padding-left: 1rem !important; padding-right: 1rem !important; }
            .overflow-x-auto { -webkit-overflow-scrolling: touch; }
            input, select, textarea { font-size: 16px !important; min-height: 42px; }
            button, a[class*="rounded-xl"], a[class*="rounded-lg"] { min-height: 38px; }
            #mobileDrawer nav a { padding-top: 0.7rem; padding-bottom: 0.7rem; font-size: 13px; }
            footer { padding-left: 1rem !important; padding-right: 1rem !important; }
        }

        /* Mobile only: DigiKhata strong orange theme (laptop purana navy/green hi rahega) */
        @media (max-width: 1023px) {
            :root { --theme-primary:#e64a19; --theme-primary-dark:#bf360c; --theme-primary-light:#ff6d00; --theme-accent:#ff4d00; --theme-accent-hover:#e63e00; --theme-surface:#fff8f2; --theme-table-header:#ffe8d6; --theme-text:#3e2723; }
            body { background-color:#fff8f2 !important; }
            main { padding-bottom: 6.5rem !important; }
            .bg-emerald-500 { background:linear-gradient(135deg,#ff6d00,#e64a19) !important; }
            .hover\:bg-emerald-600:hover { background:#d84315 !important; }
            .text-emerald-600, .text-emerald-500 { color:#e64a19 !important; }
            .text-navy-800, .text-navy-700 { color:#bf360c !important; }
            .bg-navy-800, .bg-navy-900 { background-color:#212121 !important; }
            .border-emerald-500, .focus\:border-emerald-500:focus { border-color:#ff5722 !important; }
            input:focus, select:focus, textarea:focus { border-color:#ff5722 !important; box-shadow:0 0 0 3px rgba(255,87,34,.25) !important; }
            table thead tr { background-color:#ffe8d6 !important; }

            /* Mobile tables: Design 1 Customer Khata Cards style.
               Har record ek card, side scroll nahi, arrow nishan nahi.
               Laptop (lg+) par purani table waisi hi rehti hai. */
            .overflow-x-auto { overflow: visible !important; }
            table.mobile-card-table { display:block; width:100% !important; min-width:0 !important; border-collapse:separate; }
            table.mobile-card-table > thead { display:none !important; }
            table.mobile-card-table > tbody, table.mobile-card-table > tfoot { display:block; width:100%; }
            table.mobile-card-table > tbody > tr, table.mobile-card-table > tfoot > tr {
                display:block; width:100%; margin:0 0 .8rem; padding:.55rem 1rem .7rem;
                background:#fff; border:1px solid #ffe0cc; border-radius:1.25rem;
                box-shadow:0 6px 22px rgba(230,74,25,.08);
            }
            table.mobile-card-table > tfoot > tr { background:#fff3e8; border-color:#ffb27d; }
            table.mobile-card-table td {
                display:flex; align-items:center; justify-content:space-between; gap:1rem;
                width:100% !important; max-width:none !important; padding:.5rem 0 !important;
                border:0; border-bottom:1px dashed #ffe0cc; text-align:right !important;
                white-space:normal !important; overflow-wrap:anywhere;
            }
            table.mobile-card-table td:last-child { border-bottom:0; }
            table.mobile-card-table td::before {
                content:attr(data-label); flex:0 0 38%; max-width:38%; text-align:left;
                font-size:.68rem; font-weight:800; letter-spacing:.04em; text-transform:uppercase; color:#a1887f;
            }
            table.mobile-card-table td[data-label=""]::before { display:none; }
            table.mobile-card-table td[data-label=""] { justify-content:flex-end; }
            table.mobile-card-table td.card-title { font-size:1rem; font-weight:800; color:#3e2723; border-bottom:2px solid #ffe0cc; padding:.65rem 0 !important; }
            table.mobile-card-table td.card-empty { justify-content:center; text-align:center !important; color:#8d6e63; font-weight:700; }
            table.mobile-card-table td:has(input, select, textarea) { flex-direction:column; align-items:stretch; text-align:left !important; }
            table.mobile-card-table td:has(input, select, textarea)::before { flex:none; max-width:none; }
            table.mobile-card-table td input, table.mobile-card-table td select, table.mobile-card-table td textarea { width:100% !important; }
            table.mobile-card-table .action-row { flex-wrap:wrap; justify-content:flex-end; }
            table.mobile-card-table .action-row details > form { left:auto; right:0; max-width:85vw; }
        }

        /* Mobile lists: Design 1 Customer Khata Cards picture same-to-same.
           Avatar circle, naam+amount ek line, subtitle, status pill, rangdar actions,
           gol search aur filter chips. Arrow nishan nahi. Laptop par ye section
           chhupa rehta hai aur purani table waisi hi dikhti hai. */
        .pf-mobile { display:none; }
        @media (max-width: 1023px) {
            .pf-mobile { display:block; }
            .pf-desktop-only { display:none !important; }
            .pf-page-head h2, .pf-page-head h1, .pf-page-head p { display:none !important; }
            .pf-list-head { margin-bottom:.9rem; }
            .pf-list-title { font-size:1.65rem; line-height:1.15; font-weight:800; color:#1a1a1a; letter-spacing:-.01em; }
            .pf-list-subtitle { margin-top:.15rem; font-size:.92rem; color:#7a828e; font-weight:500; }
            .pf-search {
                display:block; width:100%; margin-top:.85rem; padding:.8rem 1.1rem;
                background:#fff; border:1px solid #e6d5c3; border-radius:999px;
                font-size:.95rem; color:#1a1a1a; outline:none;
            }
            .pf-search::placeholder { color:#8a94a3; }
            .pf-chips { display:flex; flex-wrap:wrap; gap:.55rem; margin-top:.8rem; }
            .pf-chip {
                padding:.5rem 1.15rem; background:#fff; border:1px solid #e6d5c3;
                border-radius:999px; font-size:.92rem; font-weight:700; color:#1a1a1a; cursor:pointer;
            }
            .pf-chip-active { background:linear-gradient(135deg,#ff7a00,#f24e00); border-color:#f24e00; color:#fff; }
            .pf-cards { display:flex; flex-direction:column; gap:.85rem; }
            .pf-card {
                display:flex; gap:.9rem; align-items:flex-start;
                background:#fff; border:1px solid #ead9c8; border-radius:1.25rem;
                padding:.95rem 1rem; box-shadow:0 4px 18px rgba(230,74,25,.06);
            }
            .pf-avatar {
                flex:0 0 3.25rem; width:3.25rem; height:3.25rem; border-radius:50%;
                background:#fdeadd; color:#f26522; font-size:1.35rem; font-weight:800;
                display:flex; align-items:center; justify-content:center;
            }
            .pf-card-main { flex:1; min-width:0; }
            .pf-card-line { display:flex; align-items:baseline; justify-content:space-between; gap:.75rem; }
            .pf-card-title { font-size:1.05rem; font-weight:800; color:#1a1a1a; overflow-wrap:anywhere; }
            .pf-card-amount { flex:none; font-size:1.05rem; font-weight:800; color:#1a1a1a; white-space:nowrap; }
            .pf-card-subline { align-items:center; margin-top:.1rem; }
            .pf-card-subtitle { font-size:.88rem; color:#7a828e; font-weight:500; overflow-wrap:anywhere; }
            .pf-pill { flex:none; padding:.18rem .65rem; border-radius:999px; font-size:.78rem; font-weight:700; white-space:nowrap; }
            .pf-pill-red { background:#fde3e3; color:#e03131; }
            .pf-pill-green { background:#d9f5e3; color:#0a8a4d; }
            .pf-pill-orange { background:#ffe8d6; color:#e64a19; }
            .pf-pill-blue { background:#e1ecfd; color:#1c5fd6; }
            .pf-pill-grey { background:#eceff3; color:#5b6672; }
            .pf-card-actions { display:flex; flex-wrap:wrap; align-items:center; gap:.4rem 1.6rem; margin-top:.45rem; }
            .pf-act { font-size:.95rem; font-weight:700; text-decoration:none; background:none; border:0; padding:0; cursor:pointer; }
            .pf-act-green { color:#0a8a4d; } .pf-act-blue { color:#1c5fd6; }
            .pf-act-orange { color:#f26522; } .pf-act-red { color:#e03131; }
            .pf-act-form { display:inline-flex; margin:0; }
            .pf-card-form { display:flex; flex-wrap:wrap; align-items:center; gap:.5rem; width:100%; margin-top:.35rem; }
            .pf-card-form input, .pf-card-form select { flex:1 1 7rem; min-width:0; padding:.55rem .7rem; border:1px solid #e6d5c3; border-radius:.75rem; font-size:.9rem; background:#fff; }
            .pf-card-form label { font-size:.85rem; font-weight:600; color:#3e2723; }
            .pf-empty { background:#fff; border:1px solid #ead9c8; border-radius:1.25rem; padding:1.4rem 1rem; text-align:center; color:#7a828e; font-weight:600; }
            .pf-section-label { font-size:1.05rem; font-weight:800; color:#1a1a1a; margin:.4rem 0 -.2rem; }
        }
        @media print {
            .pf-mobile { display:none !important; }
            .pf-desktop-only { display:block !important; }
        }
        @media (max-width: 480px) {
            main { padding: 0.75rem !important; }
            h2 { font-size: 1.25rem !important; }
            main form .grid-cols-3, main form .grid-cols-2 { grid-template-columns: 1fr !important; }
            .text-2xl { font-size: 1.35rem !important; }
        }

        /* Mobile create/edit forms: Design 1 Side by Side Pairs picture same-to-same.
           Orange header + CREATE/EDIT pill, cream background, uppercase labels,
           safed gol input orange dot ke saath, jahan fit ho 2 fields side by side,
           naam/address/notes full width, neeche Cancel + Save. Create aur Edit
           ek hi design. Laptop par kuch nahi badalta (sirf mobile media query). */
        .pf-form-head, .pf-flabel { display:none; }
        @media (max-width: 1023px) {
            body.pf-form-page main { background:#fdf6ee; }
            .pf-form-head {
                display:block; position:relative; overflow:hidden;
                margin:0 0 1.1rem; padding:1.15rem 1.2rem 1.25rem;
                background:linear-gradient(120deg,#ff8a00,#ff5e00 55%,#f24e00);
                border-radius:1.4rem; color:#fff;
            }
            .pf-form-head::before { content:""; position:absolute; right:-3.2rem; top:-4.5rem; width:11rem; height:11rem; border-radius:50%; background:rgba(216,67,21,.55); }
            .pf-form-head::after { content:""; position:absolute; left:-3.5rem; bottom:-5.5rem; width:10rem; height:10rem; border-radius:50%; background:rgba(255,167,38,.45); }
            .pf-form-brand { position:relative; z-index:1; font-size:.72rem; font-weight:800; letter-spacing:.14em; opacity:.92; }
            .pf-form-title { position:relative; z-index:1; margin-top:.15rem; font-size:1.7rem; line-height:1.12; font-weight:800; letter-spacing:-.01em; max-width:78%; }
            .pf-form-sub { position:relative; z-index:1; margin-top:.2rem; font-size:.92rem; font-weight:500; opacity:.95; }
            .pf-form-pill { position:absolute; z-index:1; right:1rem; top:1.15rem; background:#fff; color:#f24e00; font-size:.78rem; font-weight:800; letter-spacing:.06em; padding:.5rem 1rem; border-radius:999px; }
            .pf-hide-mobile { display:none !important; }
            .pf-form-card { background:transparent !important; border:0 !important; box-shadow:none !important; padding:0 !important; }
            form.pf-mform {
                display:grid !important; grid-template-columns:1fr 1fr !important;
                gap:.9rem .7rem; align-items:start;
                background:transparent !important; border:0 !important; box-shadow:none !important; padding:0 !important;
            }
            form.pf-mform > div:not(.pf-field):not(.pf-form-actions),
            form.pf-mform > section, form.pf-mform > fieldset { display:contents; }
            form.pf-mform > * { grid-column:span 2; min-width:0; }
            form.pf-mform .pf-field { grid-column:span 1; min-width:0; margin:0 !important; }
            form.pf-mform .pf-field.pf-full { grid-column:span 2; }
            form.pf-mform h3, form.pf-mform h4 { grid-column:span 2; font-size:1rem; font-weight:800; color:#1a1a1a; margin:.4rem 0 0; }
            .pf-flabel { display:block; font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:#8d7b72; margin:0 0 .35rem .1rem; }
            form.pf-mform .pf-field > label:not(.pf-flabel) { font-size:.68rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:#8d7b72; }
            form.pf-mform input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
            form.pf-mform select, form.pf-mform textarea, form.pf-mform .pro-select-trigger {
                width:100% !important; min-height:3.1rem; box-sizing:border-box;
                padding:.8rem .8rem .8rem 1.65rem !important;
                background:radial-gradient(circle at 15px 50%, #ff6d00 4px, transparent 4.6px) no-repeat #fff !important;
                border:1px solid #ecd9c6 !important; border-radius:.95rem !important;
                font-size:1rem !important; font-weight:700; color:#1a1a1a !important;
            }
            form.pf-mform textarea { min-height:3.4rem; }
            form.pf-mform input[type="file"] { padding:.7rem .8rem !important; font-size:.85rem !important; }
            form.pf-mform input[type="color"] { padding:.3rem .3rem .3rem 1.65rem !important; }
            form.pf-mform .pf-field-check {
                display:flex; align-items:center; gap:.55rem; min-height:3.1rem; box-sizing:border-box;
                background:#fff; border:1px solid #ecd9c6; border-radius:.95rem; padding:.7rem .8rem;
                font-size:.9rem; font-weight:700; color:#1a1a1a; text-transform:none; letter-spacing:0;
            }
            form.pf-mform .pf-field-check input { width:1.15rem; height:1.15rem; accent-color:#ff6d00; flex:none; }
            .pf-index-actions { display:flex; gap:.7rem; margin:0 0 .9rem; }
            .pf-index-cancel {
                flex:0 0 32%; display:flex; align-items:center; justify-content:center;
                background:#fdeadd; color:#e03131; font-size:1rem; font-weight:800;
                border-radius:1rem; padding:.85rem .5rem; text-decoration:none;
            }
            .pf-index-add {
                flex:1; display:flex !important; align-items:center; justify-content:center;
                background:linear-gradient(120deg,#ff8a00,#f24e00) !important; color:#fff !important;
                font-size:1rem !important; font-weight:800; border:0 !important; border-radius:1rem !important;
                padding:.85rem .5rem !important; text-decoration:none;
                box-shadow:0 10px 24px rgba(242,78,0,.28);
            }

            /* Mobile More page: Design 1 Classic Orange Pro picture */
            .pf-more-page { background:#fff3e8; }
            .pf-more-head { display:flex; align-items:center; gap:.8rem; background:#fff; border-radius:999px; padding:.55rem .7rem .55rem 1.1rem; box-shadow:0 8px 24px rgba(242,78,0,.10); }
            .pf-more-head h2 { flex:1; font-size:1.25rem; font-weight:800; color:#1a1a1a; margin:0; }
            .pf-more-close { background:none; border:0; font-size:1.3rem; font-weight:800; color:#1a1a1a; cursor:pointer; padding:0; min-height:0; }
            .pf-more-p { width:2.6rem; height:2.6rem; flex:none; border-radius:999px; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#ff8a00,#f24e00); color:#fff; font-size:1.15rem; font-weight:800; }
            .pf-more-sub { color:#8d7b72; font-weight:700; margin:1rem .2rem .4rem; }
            .pf-more-group { color:#f24e00; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; margin:1.1rem .2rem .55rem; }
            .pf-more-grid { display:grid; grid-template-columns:1fr 1fr; gap:.55rem; }
            .pf-more-link { display:flex; align-items:center; gap:.55rem; background:#fff; border-radius:999px; padding:.45rem .8rem .45rem .45rem; color:#1a1a1a !important; font-size:.82rem; font-weight:800; text-decoration:none; box-shadow:0 4px 14px rgba(26,26,26,.05); min-height:2.9rem; box-sizing:border-box; }
            .pf-more-link span:last-child { line-height:1.15; }
            .pf-more-letter { width:2rem; height:2rem; flex:none; border-radius:999px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:.9rem; font-weight:800; }
            .pf-form-actions { grid-column:span 2; display:flex; gap:.7rem; margin:0 0 .2rem; position:sticky; top:.5rem; z-index:30; }
            .pf-form-cancel {
                flex:0 0 32%; display:flex; align-items:center; justify-content:center;
                background:#fdeadd; color:#f26522; font-size:1.02rem; font-weight:800;
                border-radius:1rem; padding:1rem .5rem; text-decoration:none;
            }
            .pf-form-actions button[type="submit"], .pf-form-actions input[type="submit"] {
                flex:1; background:linear-gradient(120deg,#ff8a00,#f24e00) !important; color:#fff !important;
                font-size:1.05rem; font-weight:800; border:0; border-radius:1rem; padding:1rem .5rem;
                box-shadow:0 10px 24px rgba(242,78,0,.28); cursor:pointer;
            }
        }

        /* Daily Entry compact header: mobile + laptop dono.
           Orange header mein sirf chhote pill links, chhota title,
           Cancel/Save chhote buttons, controls bhi orange area mein.
           Form ko zyada area mile is liye header jitna compact ho saka. */
        body.pf-daily-page { background:#fff8f2; }
        body.pf-daily-page main { background:#fff8f2; padding:.5rem !important; }
        header.pf-daily-header { flex-direction:column; align-items:stretch; padding:0 !important; background:transparent; border:0; box-shadow:none; min-height:0; }
        header.pf-daily-header .pf-daily-desktop-only { display:none !important; }
        .pf-daily-head {
            position:relative; overflow:hidden; color:#fff;
            background:linear-gradient(120deg,#ff8a00,#ff5e00 55%,#f24e00);
            padding:.45rem .7rem .5rem;
        }
        .pf-daily-head::before { content:""; position:absolute; right:-3rem; top:-4.5rem; width:10rem; height:10rem; border-radius:50%; background:rgba(216,67,21,.45); }
        .pf-daily-toprow { position:relative; z-index:1; display:flex; align-items:center; gap:.4rem; }
        .pf-daily-chips { display:flex; gap:.35rem; flex-wrap:wrap; }
        .pf-daily-chip { text-align:center; padding:.28rem .65rem; border-radius:999px; background:rgba(255,255,255,.28); color:#fff !important; font-size:.72rem; font-weight:800; white-space:nowrap; text-decoration:none; line-height:1.25; }
        .pf-daily-chip-active { background:#fff; color:#f24e00 !important; }
        .pf-daily-date { margin-left:auto; display:flex; align-items:center; gap:.35rem; background:rgba(255,255,255,.28); border-radius:999px; padding:.28rem .65rem; font-size:.72rem; font-weight:800; white-space:nowrap; }
        .pf-daily-date input { background:transparent; border:0; color:#fff; font:inherit; outline:none; color-scheme:dark; }
        .pf-box { background:rgba(255,255,255,.28) !important; color:#fff !important; border:0 !important; }
        .pf-box option { color:#1a1a1a; }
        .pf-black { background:#212121 !important; color:#fff !important; border:0 !important; }
        .pf-whitesave { background:#fff !important; color:#f24e00 !important; border:0 !important; }
        .pf-modebox { background:rgba(255,255,255,.28) !important; color:#fff !important; border-radius:999px; }
        .pf-daily-titlerow { position:relative; z-index:1; display:flex; align-items:stretch; gap:.5rem; margin-top:.45rem; }
        .pf-daily-title { font-size:1.05rem; line-height:1.15; font-weight:800; letter-spacing:-.01em; white-space:nowrap; }
        .pf-daily-actions { flex:1; display:flex; gap:.5rem; }
        .pf-daily-actions .pf-daily-cancel { flex:0 0 27%; }
        .pf-daily-actions .pf-daily-save { flex:1; }
        .pf-daily-cancel {
            display:flex; align-items:center; justify-content:center;
            background:#fff; color:#e03131 !important; font-size:.78rem; font-weight:800;
            border-radius:.7rem; padding:.55rem .9rem; text-decoration:none; white-space:nowrap;
        }
        .pf-daily-save {
            background:#212121; color:#fff; font-size:.78rem; font-weight:800;
            border:0; border-radius:.7rem; padding:.55rem .9rem; cursor:pointer; white-space:nowrap;
            box-shadow:0 6px 16px rgba(33,33,33,.25);
        }
        header.pf-daily-header .pf-flow-controls {
            position:relative; z-index:1; margin-top:.35rem;
            justify-content:flex-start !important; gap:.3rem !important;
            font-size:.68rem;
        }
        header.pf-daily-header .pf-flow-controls:empty { display:none; }
        header.pf-daily-header .pf-flow-controls input,
        header.pf-daily-header .pf-flow-controls select,
        header.pf-daily-header .pf-flow-controls button,
        header.pf-daily-header .pf-flow-controls > span {
            font-size:.68rem !important; padding:.24rem .5rem !important; border-radius:.5rem !important;
            min-height:0 !important; line-height:1.3;
        }
        body.pf-daily-page .pf-daily-bottom button[type="submit"] { display:none !important; }
        @media (max-width: 1023px) {
            .pf-daily-title { font-size:1rem; }
            .pf-daily-chip { font-size:.68rem; padding:.26rem .55rem; }
            body.pf-daily-page table.mobile-card-table td.card-empty {
                justify-content:flex-start; text-align:left !important;
                color:#e64a19; font-weight:800; text-transform:uppercase; letter-spacing:.04em;
            }
            body.pf-daily-page table.mobile-card-table td input,
            body.pf-daily-page table.mobile-card-table td select {
                background:#fdeadd !important; border:1px solid #ffd8bd !important;
                color:#e64a19 !important; font-weight:800; border-radius:.8rem;
            }
            body.pf-daily-page form .grid { grid-template-columns:1fr 1fr !important; }
            body.pf-daily-page form .grid > * { min-width:0; }
        }

    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'] },
                    colors: {
                        navy: { 900: '{{ $tpd }}', 800: '{{ $tp }}', 700: '{{ $tpl }}', 600: '{{ $tpl }}' },
                        emerald: { 500: '{{ $ta }}', 600: '{{ $tah }}', 400: '{{ $ta }}' },
                        surface: '{{ $ts }}',
                    }
                }
            }
        }
    </script>
</head>
@php $hideSidebar = trim($__env->yieldContent('hide_sidebar')) === '1'; $flowTitle = trim($__env->yieldContent('flow_title')); $flowStep = trim($__env->yieldContent('flow_step')); $flowFormId = trim($__env->yieldContent('flow_form_id')); $flowSaveLabel = trim($__env->yieldContent('flow_save_label')) ?: 'Save'; $flowDate = trim($__env->yieldContent('flow_date')) ?: now()->toDateString(); $flowShift = trim($__env->yieldContent('flow_shift')); @endphp
<body class="{{ $flowStep ? 'pf-daily-page ' : '' }}{{ $hideSidebar ? 'h-screen h-[100dvh] overflow-hidden' : 'min-h-screen lg:h-screen lg:overflow-hidden' }} flex bg-surface text-slate-800 antialiased">
    {{-- Deep Navy Fixed Sidebar (hidden only on POS sale page) --}}
    @unless ($hideSidebar)
    <aside class="sidebar-scroll hidden lg:flex lg:flex-col w-[264px] lg:h-screen lg:overflow-y-auto bg-gradient-to-b from-navy-800 to-navy-900 text-white shrink-0 justify-between border-r border-navy-900/50">
        <div class="min-w-0">
            <div class="px-4 py-3.5 min-h-[4rem] flex items-center border-b border-white/10 bg-navy-900/40">
                @include('partials.logo', ['light' => true])
            </div>

            <nav class="p-3.5 space-y-1 text-[13px] font-medium">
                <a href="{{ route('home') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-white/10 hover:text-white transition-all">
                    <x-icon name="home" />
                    <span>Home Page</span>
                </a>
                @if (auth()->user()->isSuperAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="shield" />
                        <span>Super Admin</span>
                    </a>
                    <a href="{{ route('admin.tenants.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.tenants.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="clients" />
                        <span>Clients &amp; Subscriptions</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="settings" />
                        <span>Home Page Settings</span>
                    </a>
                    <a href="{{ route('admin.themes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('admin.themes.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="palette" />
                        <span>Theme &amp; Colors</span>
                    </a>
                    <a href="{{ route('backup.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('backup.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="shield" />
                        <span>Backup &amp; Restore</span>
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        <x-icon name="dashboard" />
                        <span>Dashboard</span>
                    </a>

                    @can('sales.view')
                        <a href="{{ route('nozzle-entry.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('nozzle-entry.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="meter" />
                            <span>Daily Entry</span>
                        </a>
                        <a href="{{ route('daily-entries-record.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('daily-entries-record.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="reports" />
                            <span>Daily Entries Record</span>
                        </a>
                        <a href="{{ route('cash-book-entry-names.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('cash-book-entry-names.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="reports" />
                            <span>Cash Book Entry Names</span>
                        </a>
                    @endcan

                    @canany(['stock.view', 'sales.view'])
                        <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Fuel &amp; Sales</div>
                    @endcanany
                    @can('stock.view')
                        <a href="{{ route('products.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('products.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="fuel" />
                            <span>Products &amp; Prices</span>
                        </a>
                        <a href="{{ route('tanks.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('tanks.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="tank" />
                            <span>Tanks &amp; Dip Stock</span>
                        </a>
                        <a href="{{ route('stock-ledger.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('stock-ledger.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="reports" />
                            <span>Stock Ledger</span>
                        </a>
                    @endcan
                    @can('sales.view')
                        @if (auth()->user()->tenant?->hasFuelType('cng'))<a href="{{ route('meters.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('meters.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="meter" />
                            <span>Meters &amp; CNG</span>
                        </a>@endif
                        <a href="{{ route('trips.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('trips.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="truck" />
                            <span>Driver Trips</span>
                        </a>
                        <a href="{{ route('drivers.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('drivers.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="employees" />
                            <span>Drivers</span>
                        </a>
                    @endcan

                    @canany(['purchases.view', 'sales.view', 'expenses.view', 'daily_closing.view', 'employees.view'])
                        <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Finance &amp; Closing</div>
                    @endcanany
                    @can('purchases.view')
                        <a href="{{ route('purchases.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('purchases.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="purchase" />
                            <span>Purchases &amp; Suppliers</span>
                        </a>
                    @endcan
                    @can('sales.view')
                        <a href="{{ route('customers.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('customers.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="credit" />
                            <span>Customer Credit</span>
                        </a>
                    @endcan
                    @can('expenses.view')
                        <a href="{{ route('finance.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('finance.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="wallet" />
                            <span>Cash &amp; Bank Accounts</span>
                        </a>
                        <a href="{{ route('expenses.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('expenses.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="expense" />
                            <span>Expenses</span>
                        </a>
                    @endcan
                    @can('daily_closing.view')
                        <a href="{{ route('closings.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('closings.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="closing" />
                            <span>Shifts &amp; Daily Closing</span>
                        </a>
                    @endcan
                    @can('employees.view')
                        <a href="{{ route('employees.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('employees.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="employees" />
                            <span>Employees &amp; Roles</span>
                        </a>
                    @endcan

                    @canany(['accounting.view', 'reports.view'])
                        <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Accounting &amp; Reports</div>
                    @endcanany
                    @can('accounting.view')
                        <a href="{{ route('accounting.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('accounting.index') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="accounting" />
                            <span>Double-Entry Accounting</span>
                        </a>
                        <a href="{{ route('accounting.profit-loss') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('accounting.profit-loss*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="reports" />
                            <span>Profit &amp; Loss</span>
                        </a>
                        <a href="{{ route('accounting.balance-sheet') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('accounting.balance-sheet*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="accounting" />
                            <span>Balance Sheet</span>
                        </a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('reports.index') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="reports" />
                            <span>Reports &amp; Export</span>
                        </a>
                        <a href="{{ route('reports.stock') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('reports.stock*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="tank" />
                            <span>Month-End Stock Report</span>
                        </a>
                    @endcan

                    @can('audit.view')
                        <a href="{{ route('audit.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('audit.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="settings" />
                            <span>Audit Trail</span>
                        </a>
                    @endcan

                    @can('settings.manage')
                        <div class="pt-3 pb-1 px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Settings</div>
                        <a href="{{ route('site-settings.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('site-settings.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="settings" />
                            <span>Site Settings</span>
                        </a>
                    @endcan
                    @can('backup.manage')
                        <a href="{{ route('backup.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl {{ request()->routeIs('backup.*') ? 'bg-emerald-500 text-white font-semibold shadow-md shadow-emerald-500/20' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                            <x-icon name="shield" />
                            <span>Backup &amp; Restore</span>
                        </a>
                    @endcan
                @endif
            </nav>
        </div>

        @php
            $dashSite = \App\Models\SiteSetting::allAsMap(auth()->user()->tenant_id);
            $sidebarImg = $dashSite['sidebar_card_image'] ?? ($dashSite['logo_path'] ?? null);
        @endphp
        <div class="p-4">
            <div class="rounded-2xl overflow-hidden relative border border-white/10 p-4 bg-gradient-to-br from-navy-800 via-navy-900 to-emerald-900 shadow-lg shadow-navy-900/30">
                <div class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-emerald-400/20 blur-xl"></div>
                <div class="absolute -left-8 -bottom-10 w-24 h-24 rounded-full bg-emerald-500/10 blur-xl"></div>
                <div class="relative">
                    @if ($sidebarImg)
                        <img src="{{ asset($sidebarImg) }}" alt="Brand" class="w-10 h-10 rounded-full object-cover mb-2.5 border border-white/20 shadow-md">
                    @endif
                    <div class="text-sm font-extrabold leading-snug text-white">{{ \App\Models\SiteSetting::footerTagline(auth()->user()->tenant_id) }}</div>
                    <div class="mt-1.5 flex items-center gap-1.5 text-[10px] font-semibold text-emerald-300/90">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 shrink-0"></span>
                        <span class="truncate">{{ ! empty($dashSite['sidebar_card_subtitle']) ? $dashSite['sidebar_card_subtitle'] : (auth()->user()->isSuperAdmin() ? 'Platform Control Center' : (auth()->user()->tenant->name ?? 'PSO ERP')) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </aside>
    @endunless

    {{-- Main Column (Locked Header + Independent Scrollable Content) --}}
    <div class="flex-1 flex flex-col min-w-0 {{ $hideSidebar ? 'h-full overflow-hidden' : 'lg:h-screen lg:overflow-hidden' }}">
        {{-- Premium Top Header --}}
        <header class="{{ $flowStep ? 'pf-daily-header ' : '' }}shrink-0 min-h-[68px] bg-white {{ $hideSidebar ? 'border-b-[3px] border-emerald-500' : 'border-b border-slate-200/80 shadow-sm shadow-navy-900/[0.03]' }} px-5 sm:px-7 py-2.5 flex items-center justify-between gap-4 z-30">
            @if ($flowStep)
            <div class="pf-daily-head">
                <div class="pf-daily-toprow">
                    <nav class="pf-daily-chips" aria-label="Daily Entry pages">
                        <a href="{{ route('nozzle-entry.index', array_filter(['date' => $flowDate, 'shift' => $flowShift])) }}" class="pf-daily-chip {{ $flowStep === '1' ? 'pf-daily-chip-active' : '' }}">1. Nozzle</a>
                        <a href="{{ route('cash-sale.index', array_filter(['date' => $flowDate, 'shift' => $flowShift])) }}" class="pf-daily-chip {{ $flowStep === '2' ? 'pf-daily-chip-active' : '' }}">2. Cash Sale</a>
                        <a href="{{ route('cash-book.index', array_filter(['date' => $flowDate, 'shift' => $flowShift])) }}" class="pf-daily-chip {{ $flowStep === '3' ? 'pf-daily-chip-active' : '' }}">3. Cash Book</a>
                    </nav>
                    <form method="GET" action="{{ $flowStep === '1' ? route('nozzle-entry.index') : ($flowStep === '2' ? route('cash-sale.index') : route('cash-book.index')) }}" class="pf-daily-date"><span aria-hidden="true">▦</span><input type="date" name="date" value="{{ $flowDate }}" onchange="this.form.requestSubmit()" aria-label="Date">@if ($flowShift)<input type="hidden" name="shift" value="{{ $flowShift }}">@endif</form>
                </div>
                @if ($hideSidebar)<div class="pf-flow-controls flex flex-wrap items-center gap-x-2 gap-y-1">@yield('flow_header')</div>@endif
                <div class="pf-daily-titlerow">
                    <div class="pf-daily-actions">
                        <a href="{{ route('dashboard') }}" class="pf-daily-cancel">Cancel</a>
                        <button type="submit" form="{{ $flowFormId }}" class="pf-daily-save">{{ $flowSaveLabel }}</button>
                    </div>
                </div>
            </div>
            @endif
            <div class="pf-daily-desktop-only flex items-center gap-3 min-w-0">
                @unless ($hideSidebar)
                <button type="button" onclick="document.getElementById('mobileDrawer').classList.toggle('hidden')" class="lg:hidden p-2 rounded-xl bg-surface border border-slate-200 text-navy-800 hover:bg-slate-100 shrink-0" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                @endunless
                @if ($hideSidebar)
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg sm:text-[22px] font-extrabold text-slate-900 tracking-tight truncate">{{ $flowTitle ?: 'POS Sale' }} — {{ auth()->user()->accessibleStations()->first()?->name ?? auth()->user()->tenant->name }}</h1>
                        
                    </div>
                </div>
                @else
                <a href="{{ route('home') }}" class="lg:hidden font-extrabold text-navy-800 text-sm shrink-0">PSO <span class="text-emerald-500">ERP</span></a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-sm sm:text-base font-extrabold text-navy-800 tracking-tight truncate">
                            {{ \App\Models\SiteSetting::dashboardTitle(auth()->user()->tenant_id) }}
                        </h1>
                        <span class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200/80 text-[10px] font-bold text-emerald-700 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Live
                        </span>
                    </div>
                    <p class="hidden sm:block text-[11px] font-medium text-slate-400 truncate">
                        {{ auth()->user()->isSuperAdmin() ? 'SaaS Super Admin Console' : (auth()->user()->tenant->name ?? 'Station Operations') }}
                    </p>
                </div>
                @endif
            </div>

            @if ($hideSidebar && ! $flowStep)<div class="pf-flow-controls flex-1 min-w-0 flex flex-wrap items-center justify-center gap-x-2 gap-y-1">@yield('flow_header')</div>@endif
            <div class="pf-daily-desktop-only flex items-center gap-3 shrink-0">
                {{-- Multi-Pump Station Switcher OR Single Pump Badge --}}
                @if (! $hideSidebar && ! auth()->user()->isSuperAdmin() && auth()->user()->tenant)
                    @php
                        $headerTenant = auth()->user()->tenant;
                        $headerStations = auth()->user()->accessibleStations();
                        $selectedId = session('selected_station_id', 'all');
                    @endphp

                    @if ($headerTenant->isMultiPump() && $headerStations->count() > 1)
                        <form method="POST" action="{{ route('stations.switch') }}" class="flex items-center">
                            @csrf
                            <select name="station_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-surface text-xs font-bold text-navy-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                @if (auth()->user()->isBusinessOwner())
                                    <option value="all" {{ $selectedId === 'all' ? 'selected' : '' }}>All Branches ({{ $headerStations->count() }})</option>
                                @endif
                                @foreach ($headerStations as $st)
                                    <option value="{{ $st->id }}" {{ (string) $selectedId === (string) $st->id ? 'selected' : '' }}>
                                        {{ $st->name }} ({{ $st->code }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @elseif ($headerStations->first())
                        <span class="hidden sm:inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-surface border border-slate-200/80 text-xs font-bold text-navy-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ $headerStations->first()->name }}
                        </span>
                    @endif
                @endif

                @unless ($hideSidebar) @include('partials.notification-bell') @endunless

                @if ($hideSidebar)
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-navy-800 hover:bg-navy-700 text-white text-xs font-extrabold whitespace-nowrap">Back</a>
                @endif

                {{-- Pro User Profile Dropdown --}}
                @unless ($hideSidebar)<div class="relative pl-3 border-l border-slate-200/80" id="userDropdownWrapper">
                    <button type="button" onclick="toggleUserDropdown()" class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl hover:bg-surface border border-transparent hover:border-slate-200/80 transition-all focus:outline-none">
                        @if (auth()->user()->profile_photo)
                            <img src="{{ asset(auth()->user()->profile_photo) }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-emerald-500/25">
                        @else
                            <div class="w-9 h-9 rounded-full {{ $hideSidebar ? 'bg-amber-500' : 'bg-gradient-to-br from-navy-800 to-navy-700 ring-2 ring-emerald-500/20' }} text-white text-xs font-extrabold flex items-center justify-center">
                                {{ $hideSidebar ? collect(explode(' ', auth()->user()->name))->map(fn($w)=>strtoupper(substr($w,0,1)))->take(2)->implode('') : strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="hidden sm:block text-left leading-tight">
                            <div class="text-xs font-bold text-navy-800">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] font-semibold text-emerald-600">{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</div>
                        </div>
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div id="userDropdownMenu" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-slate-200 shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-slate-100">
                            <div class="text-xs font-extrabold text-navy-800 truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                        </div>

                        <div class="py-1 text-xs font-semibold text-slate-700">
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface hover:text-navy-800">
                                <x-icon name="user" class="w-4 h-4 text-slate-400" />
                                <span>My Profile &amp; Photo</span>
                            </a>
                            <a href="{{ auth()->user()->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface hover:text-navy-800">
                                <x-icon name="dashboard" class="w-4 h-4 text-slate-400" />
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface hover:text-navy-800">
                                <x-icon name="home" class="w-4 h-4 text-slate-400" />
                                <span>Public Home Page</span>
                            </a>
                            @if (auth()->user()->isSuperAdmin())
                                <a href="{{ route('admin.settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface text-emerald-700">
                                    <x-icon name="settings" class="w-4 h-4" />
                                    <span>Home Page Settings</span>
                                </a>
                                <a href="{{ route('admin.themes.index') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface text-navy-800">
                                    <x-icon name="palette" class="w-4 h-4" />
                                    <span>Theme &amp; Colors</span>
                                </a>
                            @else
                                @can('settings.manage')
                                    <a href="{{ route('site-settings.index') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-surface text-emerald-700">
                                        <x-icon name="settings" class="w-4 h-4" />
                                        <span>Site Settings</span>
                                    </a>
                                @endcan
                            @endif
                        </div>

                        <div class="border-t border-slate-100 pt-1 mt-1">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-xs font-bold text-red-600 hover:bg-red-50">
                                    <x-icon name="logout" class="w-4 h-4" />
                                    <span>Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>@endunless
            </div>
        </header>

        {{-- Page Body (Scrollable Area) --}}
        <main class="{{ $hideSidebar ? 'flex-1 min-h-0 overflow-hidden p-3 sm:p-4 flex flex-col' : 'flex-1 overflow-y-auto overflow-x-hidden p-5 sm:p-7 space-y-6' }}">
            @if (session('status'))
                <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-medium space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @yield('content')
        </main>

        {{-- Footer (hidden on POS: no-scroll sale screen) --}}
        @unless ($hideSidebar)
        <footer class="shrink-0 border-t border-slate-200/80 bg-gradient-to-r from-white via-emerald-50/40 to-white px-5 sm:px-7 py-3">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-2.5 text-xs text-slate-500">
                <div class="flex items-center gap-3 min-w-0">
                    @if (! empty($dashSite['logo_path']))
                        <img src="{{ asset($dashSite['logo_path']) }}" alt="Logo" class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-sm shrink-0">
                    @endif
                    <div class="min-w-0 text-center sm:text-left">
                        <div class="font-extrabold text-navy-800 truncate">{{ \App\Models\SiteSetting::softwareName(auth()->user()->tenant_id) }}</div>
                        <div class="text-[11px] font-semibold text-emerald-600 truncate">{{ \App\Models\SiteSetting::footerTagline(auth()->user()->tenant_id) }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 shrink-0">
                    <span class="hidden md:inline text-slate-400">&copy; {{ now()->year }} {{ auth()->user()->tenant->name ?? \App\Models\SiteSetting::softwareName(auth()->user()->tenant_id) }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 font-semibold">{{ ! empty($dashSite['app_version']) ? $dashSite['app_version'] : 'Version 1.0.0' }}</span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 font-bold text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> {{ ! empty($dashSite['system_status']) ? $dashSite['system_status'] : 'System Online' }}
                    </span>
                </div>
            </div>
        </footer>
        @endunless
    </div>

    {{-- Global Pro Limit / Alert Modal --}}
    @if (session('limit_modal'))
        @php $lm = session('limit_modal'); @endphp
        <div id="limitAlertModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-navy-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden animate-[fadeIn_0.18s_ease-out]">
                <div class="bg-gradient-to-r from-amber-500 to-red-500 px-6 py-4 text-white flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center font-extrabold text-sm">!</div>
                        <h3 class="text-base font-extrabold tracking-tight">{{ $lm['title'] ?? 'Limit Reached' }}</h3>
                    </div>
                    <button type="button" onclick="document.getElementById('limitAlertModal').remove()" class="text-white/80 hover:text-white font-bold text-lg leading-none">×</button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-sm text-slate-600 leading-relaxed">{{ $lm['message'] ?? '' }}</p>

                    @if (! empty($lm['details']))
                        <div class="rounded-2xl bg-surface border border-slate-200/80 p-4 space-y-2 text-xs">
                            @foreach ($lm['details'] as $label => $value)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500 font-semibold">{{ $label }}</span>
                                    <span class="font-extrabold text-navy-800">{{ $value }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        @if (! empty($lm['action_url']) && ! empty($lm['action_label']))
                            <a href="{{ $lm['action_url'] }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-sm">
                                {{ $lm['action_label'] }}
                            </a>
                        @endif
                        <button type="button" onclick="document.getElementById('limitAlertModal').remove()" class="px-5 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-700 text-white text-xs font-bold">
                            Understood
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Mobile More page: Design 1 Classic Orange Pro picture, sirf ye page --}}
    @unless ($hideSidebar)
    <div id="mobileDrawer" class="hidden fixed inset-0 z-50 lg:hidden pf-more-page overflow-y-auto">
        <div class="p-4 pb-32 max-w-xl mx-auto">
            <div class="pf-more-head">
                <button type="button" class="pf-more-close" onclick="document.getElementById('mobileDrawer').classList.add('hidden')" aria-label="Close">&#9776;</button>
                <h2>More</h2>
                <span class="pf-more-p">{{ strtoupper(substr($softwareName ?? 'P', 0, 1)) }}</span>
            </div>
            <p class="pf-more-sub">Saare links, groups mein</p>
            @if (auth()->user()->isSuperAdmin())
                <p class="pf-more-group">Super Admin</p>
                <div class="pf-more-grid">
                    <a href="{{ route('admin.dashboard') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">S</span><span>Super Admin</span></a><a href="{{ route('admin.tenants.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#d81b60">C</span><span>Clients &amp; Subscriptions</span></a><a href="{{ route('admin.settings.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">H</span><span>Home Page Settings</span></a><a href="{{ route('admin.themes.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#fb8c00">T</span><span>Theme &amp; Colors</span></a><a href="{{ route('backup.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#5e35b1">B</span><span>Backup</span></a><a href="{{ route('home') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#1e88e5">H</span><span>Home Page</span></a>
                </div>
            @else
                <p class="pf-more-group">Roz ka Kaam</p>
                <div class="pf-more-grid">
                    <a href="{{ route('dashboard') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">D</span><span>Dashboard</span></a>
                    @can('sales.view')
                    <a href="{{ route('daily-entries-record.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">D</span><span>Daily Record</span></a><a href="{{ route('cash-book-entry-names.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#d81b60">E</span><span>Entry Names</span></a>
                    @if (auth()->user()->tenant?->hasFuelType('cng'))<a href="{{ route('meters.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">M</span><span>Meters &amp; CNG</span></a>@endif
                    <a href="{{ route('trips.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#fb8c00">T</span><span>Driver Trips</span></a><a href="{{ route('drivers.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#5e35b1">D</span><span>Drivers</span></a>
                    @endcan
                    @can('daily_closing.view')<a href="{{ route('closings.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#1e88e5">S</span><span>Shifts &amp; Closing</span></a>@endcan
                </div>
                <p class="pf-more-group">Khata &amp; Paisay</p>
                <div class="pf-more-grid">
                    @can('sales.view')<a href="{{ route('customers.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">C</span><span>Cust. Credit</span></a>@endcan
                    @can('purchases.view')<a href="{{ route('purchases.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#d81b60">P</span><span>Purchases</span></a>@endcan
                    @can('expenses.view')<a href="{{ route('finance.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">C</span><span>Cash &amp; Bank</span></a><a href="{{ route('expenses.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#fb8c00">E</span><span>Expenses</span></a>@endcan
                </div>
                <p class="pf-more-group">Stock</p>
                <div class="pf-more-grid">
                    @can('stock.view')<a href="{{ route('products.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">P</span><span>Products</span></a><a href="{{ route('tanks.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#d81b60">T</span><span>Tanks &amp; Dip</span></a><a href="{{ route('stock-ledger.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">S</span><span>Stock Ledger</span></a>@endcan
                </div>
                <p class="pf-more-group">Reports &amp; Settings</p>
                <div class="pf-more-grid">
                    @can('reports.view')<a href="{{ route('reports.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#f24e00">R</span><span>Reports</span></a><a href="{{ route('reports.stock') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#1e88e5">S</span><span>Stock Report</span></a>@endcan
                    @can('accounting.view')<a href="{{ route('accounting.profit-loss') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#d81b60">P</span><span>Profit &amp; Loss</span></a><a href="{{ route('accounting.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#5e35b1">A</span><span>Accounting</span></a><a href="{{ route('accounting.balance-sheet') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">B</span><span>Balance Sheet</span></a>@endcan
                    @can('settings.manage')<a href="{{ route('site-settings.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#00897b">S</span><span>Settings</span></a>@endcan
                    @can('employees.view')<a href="{{ route('employees.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#fb8c00">E</span><span>Employees</span></a>@endcan
                    @can('audit.view')<a href="{{ route('audit.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#5e35b1">A</span><span>Audit Trail</span></a>@endcan
                    @can('backup.manage')<a href="{{ route('backup.index') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#5e35b1">B</span><span>Backup</span></a>@endcan
                    <a href="{{ route('home') }}" class="pf-more-link"><span class="pf-more-letter" style="background:#1e88e5">H</span><span>Home Page</span></a>
                </div>
            @endif
        </div>
    </div>
    @endunless

    <script>
        function toggleUserDropdown() {
            const menu = document.getElementById('userDropdownMenu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }
        document.addEventListener('click', function (event) {
            const wrapper = document.getElementById('userDropdownWrapper');
            const menu = document.getElementById('userDropdownMenu');
            if (wrapper && menu && !wrapper.contains(event.target)) {
                menu.classList.add('hidden');
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                const menu = document.getElementById('userDropdownMenu');
                if (menu) menu.classList.add('hidden');
                document.querySelectorAll('.pro-select-panel').forEach(p => p.classList.add('hidden'));
            }
        });

        (function initProSearchableDropdowns() {
            function enhanceSelect(select) {
                if (select.dataset.proSelectInit === '1') return;
                select.dataset.proSelectInit = '1';

                const wrapper = document.createElement('div');
                wrapper.className = 'relative pro-select-wrapper w-full';
                if (select.classList.contains('w-auto')) {
                    wrapper.classList.remove('w-full');
                }

                select.parentNode.insertBefore(wrapper, select);
                wrapper.appendChild(select);

                // Keep select focusable for native HTML5 validation while visually hidden
                select.style.position = 'absolute';
                select.style.opacity = '0';
                select.style.pointerEvents = 'none';
                select.style.width = '1px';
                select.style.height = '1px';
                select.tabIndex = -1;

                const trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'pro-select-trigger w-full flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-slate-300 bg-white text-left text-xs font-medium text-navy-800 hover:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 transition-all';

                const labelSpan = document.createElement('span');
                labelSpan.className = 'truncate';

                const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chevron.setAttribute('class', 'w-3.5 h-3.5 text-slate-400 shrink-0');
                chevron.setAttribute('fill', 'none');
                chevron.setAttribute('viewBox', '0 0 24 24');
                chevron.setAttribute('stroke', 'currentColor');
                chevron.setAttribute('stroke-width', '2.2');
                chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>';

                trigger.appendChild(labelSpan);
                trigger.appendChild(chevron);
                wrapper.appendChild(trigger);

                const panel = document.createElement('div');
                panel.className = 'pro-select-panel hidden absolute left-0 right-0 mt-1.5 z-50 bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden min-w-[210px]';

                const searchWrap = document.createElement('div');
                searchWrap.className = 'p-2 border-b border-slate-100 bg-slate-50/80';

                const searchInput = document.createElement('input');
                searchInput.type = 'text';
                searchInput.placeholder = 'Search...';
                searchInput.className = 'w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs text-navy-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500';
                searchWrap.appendChild(searchInput);

                const list = document.createElement('div');
                list.className = 'max-h-56 overflow-y-auto py-1 text-xs';

                panel.appendChild(searchWrap);
                panel.appendChild(list);
                wrapper.appendChild(panel);

                function syncTriggerLabel() {
                    const selected = select.options[select.selectedIndex];
                    labelSpan.textContent = selected ? selected.text : 'Select...';
                }

                function renderOptions(filterText = '') {
                    list.innerHTML = '';
                    const q = filterText.trim().toLowerCase();
                    let visibleCount = 0;

                    Array.from(select.options).forEach((opt) => {
                        if (opt.hidden || opt.style.display === 'none') return;
                        if (q && !opt.text.toLowerCase().includes(q)) return;

                        visibleCount++;
                        const item = document.createElement('button');
                        item.type = 'button';
                        const isSelected = opt.value === select.value;
                        item.className = 'w-full text-left px-3 py-2 flex items-center justify-between gap-2 transition-colors ' +
                            (isSelected ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-700 hover:bg-slate-50');
                        item.textContent = opt.text;
                        if (opt.disabled) {
                            item.disabled = true;
                            item.className += ' opacity-50 cursor-not-allowed';
                        } else {
                            item.addEventListener('click', function () {
                                select.value = opt.value;
                                syncTriggerLabel();
                                panel.classList.add('hidden');
                                select.dispatchEvent(new Event('change', { bubbles: true }));
                            });
                        }
                        list.appendChild(item);
                    });

                    if (visibleCount === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'px-3 py-2.5 text-center text-slate-400 text-xs';
                        empty.textContent = 'No matching options';
                        list.appendChild(empty);
                    }
                }

                trigger.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const wasHidden = panel.classList.contains('hidden');
                    document.querySelectorAll('.pro-select-panel').forEach(p => p.classList.add('hidden'));
                    if (wasHidden) {
                        searchInput.value = '';
                        renderOptions('');
                        panel.classList.remove('hidden');
                        setTimeout(() => searchInput.focus(), 10);
                    }
                });

                searchInput.addEventListener('input', function () {
                    renderOptions(this.value);
                });

                searchInput.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        const firstBtn = list.querySelector('button:not([disabled])');
                        if (firstBtn) firstBtn.click();
                    }
                });

                panel.addEventListener('click', function (e) {
                    e.stopPropagation();
                });

                select.addEventListener('change', syncTriggerLabel);
                syncTriggerLabel();
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('select:not([multiple]):not([data-no-search])').forEach(enhanceSelect);
            });

            document.addEventListener('click', function () {
                document.querySelectorAll('.pro-select-panel').forEach(p => p.classList.add('hidden'));
            });
        })();
    </script>
    <script>
        // Saari tables mein S.No 1, 2, 3, 4 — pehla column khud add ho jata hai.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('table').forEach(function (table) {
                if (table.dataset.noSno !== undefined || table.dataset.snoDone) return;
                var headRow = table.querySelector('thead tr');
                var body = table.querySelector('tbody');
                if (!headRow || !body) return;
                if (headRow.firstElementChild && headRow.firstElementChild.textContent.trim() === 'S.No') return;
                table.dataset.snoDone = '1';
                var th = document.createElement('th');
                th.textContent = 'S.No';
                th.className = headRow.firstElementChild ? headRow.firstElementChild.className : '';
                th.style.width = '52px'; th.style.whiteSpace = 'nowrap';
                headRow.insertBefore(th, headRow.firstElementChild);
                var n = 0;
                body.querySelectorAll(':scope > tr').forEach(function (tr) {
                    var first = tr.firstElementChild;
                    if (!first) return;
                    if (first.hasAttribute('colspan')) { first.colSpan = first.colSpan + 1; return; }
                    n++;
                    var td = document.createElement('td');
                    td.textContent = n;
                    td.className = first.className;
                    td.style.fontWeight = '700'; td.style.whiteSpace = 'nowrap';
                    tr.insertBefore(td, first);
                });
                table.querySelectorAll('tfoot tr').forEach(function (tr) {
                    var first = tr.firstElementChild;
                    if (first && first.hasAttribute('colspan')) first.colSpan = first.colSpan + 1;
                    else if (first) tr.insertBefore(document.createElement('td'), first);
                });
            });
        });
    </script>
    <script>
        // Mobile card tables: har cell par us ke column ka naam label ban jata hai,
        // taake card mein label left aur value right saaf nazar aye. Arrow nishan nahi lagta.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('table').forEach(function (table) {
                var headRow = table.querySelector('thead tr');
                if (!headRow) return;
                table.classList.add('mobile-card-table');
                var labels = Array.from(headRow.children).map(function (th) {
                    return th.textContent.replace(/\s+/g, ' ').trim();
                });
                table.querySelectorAll('tbody > tr, tfoot > tr').forEach(function (tr) {
                    Array.from(tr.children).forEach(function (td, i) {
                        if (td.colSpan > 1) {
                            td.dataset.label = '';
                            td.classList.add('card-empty');
                            return;
                        }
                        var label = labels[i] || '';
                        if (!label && td.querySelector('a, button, form')) label = 'Action';
                        td.dataset.label = label;
                        if (i === 1 && labels[0] === 'S.No') td.classList.add('card-title');
                        else if (i === 0 && labels[0] !== 'S.No') td.classList.add('card-title');
                    });
                });
            });
        });
    </script>
    <script>
        // Mobile list cards: gol search aur filter chips asal mein filter karte hain.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-pf-list]').forEach(function (list) {
                var search = list.querySelector('.pf-search');
                var chips = Array.from(list.querySelectorAll('.pf-chip'));
                var cards = Array.from(list.querySelectorAll('.pf-card'));
                var filter = 'all';
                function apply() {
                    var q = search ? search.value.trim().toLowerCase() : '';
                    cards.forEach(function (card) {
                        var okText = !q || card.textContent.toLowerCase().indexOf(q) !== -1;
                        var okFilter = filter === 'all'
                            || (filter === 'today' && card.dataset.today === '1')
                            || (card.dataset.status || '').split(/\s+/).indexOf(filter) !== -1;
                        card.style.display = okText && okFilter ? '' : 'none';
                    });
                }
                if (search) search.addEventListener('input', apply);
                chips.forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        chips.forEach(function (c) { c.classList.remove('pf-chip-active'); });
                        chip.classList.add('pf-chip-active');
                        filter = chip.dataset.pfFilter || 'all';
                        apply();
                    });
                });
            });
        });
    </script>
    <script>
        // Mobile create/edit forms: Design 1 Side by Side Pairs picture same-to-same.
        // Sirf pf-entry-form wale forms (Daily Entry / POS is mein nahi hain),
        // sirf mobile par. Create aur Edit ek hi design, sirf pill aur button badalta hai.
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.matchMedia('(max-width: 1023px)').matches) return;
            var forms = Array.from(document.querySelectorAll('form.pf-entry-form'));
            if (!forms.length) return;
            document.body.classList.add('pf-form-page');
            var fullNames = /(^|_)(name|address|notes|note|description|email|title|remarks|reason|station_id)($|_)/;
            function cleanLabel(text) {
                return (text || '').replace(/\s+/g, ' ')
                    .replace(/\((optional|e\.g\.[^)]*)\)/gi, '')
                    .replace(/\s*\(Rs\.?\)\s*/gi, ' ')
                    .replace(/[:*]+$/, '').trim();
            }
            function humanize(name) {
                return (name || '').replace(/\[\]$/, '').replace(/_id$/, '')
                    .split('_').map(function (w) { return w ? w[0].toUpperCase() + w.slice(1) : w; }).join(' ');
            }
            forms.forEach(function (form) {
                form.classList.add('pf-mform');
                var card = form.parentElement;
                var heading = card ? card.querySelector(':scope > h3, :scope > h4') : null;
                if (!heading) heading = form.querySelector('h3, h4');
                var pageTitle = document.querySelector('main h2');
                var title = form.dataset.pfTitle ? form.dataset.pfTitle : (heading ? heading.textContent.replace(/\s+/g, ' ').replace(/^\+/, '').trim()
                    : (pageTitle ? pageTitle.textContent.trim() : 'Form');
                var mode = form.dataset.pfMode === 'edit' ? 'EDIT' : 'CREATE';
                var head = document.createElement('div');
                head.className = 'pf-form-head';
                head.innerHTML = '<div class="pf-form-brand">PETROFLOW</div>'
                    + '<div class="pf-form-title"></div>'
                    + '<div class="pf-form-sub"></div>'
                    + '<span class="pf-form-pill">' + mode + '</span>';
                head.querySelector('.pf-form-title').textContent = title;
                head.querySelector('.pf-form-sub').textContent = form.dataset.pfSubtitle || 'Create / Edit same design';
                var anchor = (card && heading && card.contains(form)) ? card : form;
                anchor.parentNode.insertBefore(head, anchor);
                if (card && heading) { card.classList.add('pf-form-card'); heading.classList.add('pf-hide-mobile'); }
                if (pageTitle) pageTitle.classList.add('pf-hide-mobile');
                var pageSub = document.querySelector('main h2 + p');
                if (pageSub) pageSub.classList.add('pf-hide-mobile');

                var backLink = Array.from(document.querySelectorAll('main a')).find(function (a) {
                    return /^←?\s*Back\b/i.test(a.textContent.trim()) && !form.contains(a);
                });
                if (backLink) backLink.classList.add('pf-hide-mobile');

                form.querySelectorAll('input, select, textarea').forEach(function (field) {
                    var type = (field.getAttribute('type') || '').toLowerCase();
                    if (['hidden', 'submit', 'button', 'reset', 'image'].indexOf(type) !== -1) return;
                    if (field.closest('table, .pf-mobile, .pro-select-panel')) return;
                    var wrapLabel = field.closest('label');
                    var parent = field.parentElement;
                    var siblingLabel = parent && parent !== form ? parent.querySelector(':scope > label') : null;
                    var wrapper;
                    if (wrapLabel && wrapLabel !== form) {
                        wrapper = wrapLabel;
                    } else if (siblingLabel && parent.querySelectorAll('input, select, textarea').length === 1) {
                        wrapper = parent;
                        siblingLabel.classList.add('pf-flabel');
                    } else {
                        wrapper = document.createElement('div');
                        var target = field.closest('.pro-select-wrapper') || field;
                        target.parentNode.insertBefore(wrapper, target);
                        wrapper.appendChild(target);
                        var label = (wrapper.parentElement && wrapper.parentElement !== form)
                            ? wrapper.parentElement.querySelector(':scope > label') : null;
                        if (label) {
                            label.classList.add('pf-flabel');
                        } else {
                            label = document.createElement('label');
                            label.className = 'pf-flabel';
                            label.textContent = cleanLabel(field.getAttribute('placeholder') || field.getAttribute('title')
                                || field.getAttribute('aria-label') || humanize(field.getAttribute('name')));
                        }
                        wrapper.insertBefore(label, wrapper.firstChild);
                    }
                    wrapper.classList.add('pf-field');
                    var name = field.getAttribute('name') || '';
                    var ph = field.getAttribute('placeholder') || '';
                    if (field.tagName === 'TEXTAREA' || ['email', 'url', 'file'].indexOf(type) !== -1
                        || fullNames.test(name) || /address|notes|description/i.test(ph)
                        || /col-span-2/.test(field.className || '')) {
                        wrapper.classList.add('pf-full');
                    }
                    if (type === 'checkbox' || type === 'radio') wrapper.classList.add('pf-field-check');
                });

                var submits = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
                var submit = submits[submits.length - 1];
                if (submit) {
                    var actions = document.createElement('div');
                    actions.className = 'pf-form-actions';
                    var cancel = Array.from(form.querySelectorAll('a')).find(function (a) {
                        return /cancel/i.test(a.textContent);
                    });
                    if (!cancel && backLink) {
                        cancel = document.createElement('a');
                        cancel.href = backLink.href;
                        cancel.textContent = 'Cancel';
                    }
                    if (cancel) { cancel.className = 'pf-form-cancel'; actions.appendChild(cancel); }
                    actions.appendChild(submit);
                    // Save/Update button bottom ki jagah top par, Cancel ke saath
                    form.insertBefore(actions, form.firstChild);
                }
            });
        });
    </script>
    <script>
        // Mobile index pages: jahan Add / Cancel button reh gaya tha wahan add karo.
        // Audit: Products par Add sirf desktop table mein tha, Meters par Add tha hi
        // nahi, aur Cancel kisi index page par nahi tha. Baaki pages ka maujooda
        // Add button utha kar Cancel ke saath top row mein rakha jata hai, duplicate
        // nahi banta. Sirf mobile, laptop waisa hi.
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.matchMedia('(max-width: 1023px)').matches) return;
            var main = document.querySelector('main');
            if (!main) return;
            var extraPages = ['/accounting/profit-loss', '/accounting/balance-sheet', '/admin/settings', '/admin/themes'];
            var list = main.querySelector('[data-pf-list]');
            if (!list && extraPages.indexOf(window.location.pathname) === -1) return;
            if (main.querySelector('.pf-index-actions')) return;

            var missingAdd = {};
            @can('stock.manage')
            missingAdd['/products'] = { url: @json(route('products.create')), label: '+ Add Product' };
            @endcan
            @can('sales.create')
            missingAdd['/meters'] = { url: @json(route('meters.create')), label: '+ Add Reading' };
            @endcan

            var bar = document.createElement('div');
            bar.className = 'pf-index-actions';
            var cancel = document.createElement('a');
            cancel.className = 'pf-index-cancel';
            cancel.textContent = 'Cancel';
            cancel.href = @json(auth()->user()?->isSuperAdmin() ? route('admin.dashboard') : route('dashboard'));
            bar.appendChild(cancel);

            var addLinks = Array.from(main.querySelectorAll('a')).filter(function (a) {
                return !a.closest('.pf-card, .pf-desktop-only, .pf-form-actions') && a.offsetParent !== null;
            });
            var existing = addLinks.find(function (a) {
                return /^\+\s*(Add|Create)\b/i.test(a.textContent.replace(/\s+/g, ' ').trim());
            }) || addLinks.find(function (a) {
                return /^\+?\s*(Record Expense|Open Shift|Post|Generate)\b/i.test(a.textContent.replace(/\s+/g, ' ').trim());
            });
            if (existing) {
                existing.className = 'pf-index-add';
                bar.appendChild(existing);
            } else if (missingAdd[window.location.pathname]) {
                var add = document.createElement('a');
                add.className = 'pf-index-add';
                add.href = missingAdd[window.location.pathname].url;
                add.textContent = missingAdd[window.location.pathname].label;
                bar.appendChild(add);
            }

            if (list) list.parentNode.insertBefore(bar, list);
            else main.insertBefore(bar, main.firstChild);
        });
    </script>
    {{-- Mobile bottom nav: DigiKhata style (Home, Khata, Daily +, Stock, More) --}}
    @unless ($hideSidebar)
    @auth
    @if (! auth()->user()->isSuperAdmin())
    <nav class="lg:hidden fixed bottom-3 left-3 right-3 z-40 bg-white rounded-[1.75rem] shadow-[0_10px_35px_rgba(0,0,0,0.16)] border border-orange-100 px-2 pt-2 pb-1.5 grid grid-cols-5 items-end text-center">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('dashboard') ? 'text-[#ff4d00]' : 'text-stone-500' }}"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3l9 8h-3v9h-4v-6H10v6H6v-9H3z"/></svg>Home</a>
        <a href="{{ route('customers.index') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('customers.*') ? 'text-[#ff4d00]' : 'text-stone-500' }}"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6z"/></svg>Khata</a>
        <a href="{{ route('nozzle-entry.index') }}" class="flex flex-col items-center text-[11px] font-extrabold text-[#ff4d00]" aria-label="Daily Entry"><span class="-mt-9 w-16 h-16 rounded-full bg-gradient-to-br from-[#ff7a00] to-[#e63e00] text-white text-[11px] leading-tight font-extrabold flex items-center justify-center text-center px-1 shadow-lg shadow-orange-500/40 border-4 border-[#fff8f2]">Daily Entry</span></a>
        <a href="{{ route('tanks.index') }}" class="flex flex-col items-center gap-0.5 text-[11px] font-bold {{ request()->routeIs('tanks.*') ? 'text-[#ff4d00]' : 'text-stone-500' }}"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l9 5v10l-9 5-9-5V7z"/></svg>Stock</a>
        <button type="button" onclick="document.getElementById('mobileDrawer').classList.remove('hidden')" class="flex flex-col items-center gap-0.5 text-[11px] font-bold text-stone-500"><svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><circle cx="5" cy="5" r="2"/><circle cx="12" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/></svg>More</button>
    </nav>
    @endif
    @endauth
    @endunless
</body>
</html>
