</div> <!-- End of Main Container -->

<!-- Footer Section -->
<footer class="bg-dark text-light py-4 mt-5 no-print border-top border-secondary border-opacity-25">
    <div class="container">
        <div class="row align-items-center gy-2">
            <div class="col-md-6 text-center text-md-start">
                <span class="fw-bold text-white"><i class="fa-solid fa-bullhorn text-info me-2"></i>ComplaintCare</span>
                <span class="text-secondary small ms-2">&copy; <?= date('Y') ?> Digital Grievance & Resolution Portal</span>
            </div>
            <div class="col-md-6 text-center text-md-end small text-secondary">
                <a href="index.php" class="text-secondary text-decoration-none me-3">Home</a>
                <a href="public_complaints.php" class="text-secondary text-decoration-none me-3">Public Registry</a>
                <a href="track.php" class="text-secondary text-decoration-none">Track Status</a>
            </div>
        </div>
    </div>
</footer>

<!-- Floating Controls Container -->
<div id="ccFloatingControls" class="no-print" style="position: fixed; bottom: 22px; right: 22px; z-index: 2147483647; display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
    <button id="langToggleBtn" type="button" onclick="window.ccToggleLang()" class="btn btn-primary rounded-pill shadow-lg px-3 py-2 fw-bold small" style="cursor: pointer;" title="Switch Language (English / Bangla)">
        <i class="fa-solid fa-language me-1"></i> <span id="langLabel">Switch to BN</span>
    </button>

    <button id="themeToggleBtn" type="button" onclick="window.ccToggleTheme()" class="btn btn-dark rounded-circle shadow-lg d-flex align-items-center justify-content-center" style="width: 46px; height: 46px; cursor: pointer;" title="Toggle Dark / Light Mode">
        <i id="themeIcon" class="fa-solid fa-moon"></i>
    </button>
</div>

<style>
/* Fix Notification Dropdown Text Visibility in Light Mode */
.navbar .dropdown-menu {
    background-color: #ffffff !important;
    color: #0f172a !important;
    border: 1px solid #cbd5e1 !important;
}
.navbar .dropdown-menu * {
    color: #0f172a !important;
}
.navbar .dropdown-menu small,
.navbar .dropdown-menu .text-muted {
    color: #475569 !important;
}
.navbar .dropdown-menu a,
.navbar .dropdown-menu .text-primary {
    color: #0d6efd !important;
    font-weight: 600 !important;
}
.navbar .dropdown-menu .alert-danger,
.navbar .dropdown-menu [style*="background"] {
    color: #7f1d1d !important;
}

/* High-Priority Dark Mode Overrides */
html.dark-mode, html.dark-mode body {
    background: #0b1120 !important;
    background-color: #0b1120 !important;
    color: #e2e8f0 !important;
}
html.dark-mode .card,
html.dark-mode .card-custom,
html.dark-mode .stat-card,
html.dark-mode .modal-content,
html.dark-mode .bg-white {
    background: #1e293b !important;
    background-color: #1e293b !important;
    color: #f8fafc !important;
    border-color: #334155 !important;
}
html.dark-mode .navbar .dropdown-menu {
    background-color: #1e293b !important;
    color: #f8fafc !important;
    border-color: #475569 !important;
}
html.dark-mode .navbar .dropdown-menu * {
    color: #f1f5f9 !important;
}
html.dark-mode .navbar .dropdown-menu small,
html.dark-mode .navbar .dropdown-menu .text-muted {
    color: #94a3b8 !important;
}
html.dark-mode .navbar .dropdown-menu a,
html.dark-mode .navbar .dropdown-menu .text-primary {
    color: #38bdf8 !important;
}
html.dark-mode .navbar .dropdown-menu .border,
html.dark-mode .navbar .dropdown-menu [class*="bg-"] {
    background-color: #291d24 !important;
    border-color: #7f1d1d !important;
    color: #fecaca !important;
}
html.dark-mode .text-dark { color: #f8fafc !important; }
html.dark-mode .text-secondary, html.dark-mode .text-muted { color: #94a3b8 !important; }
html.dark-mode .bg-light, html.dark-mode .table-light, html.dark-mode .table-light th {
    background-color: #0f172a !important;
    color: #cbd5e1 !important;
    border-color: #334155 !important;
}

/* Fix Bootstrap 5 Table White Background in Dark Mode */
html.dark-mode .table {
    --bs-table-bg: #1e293b !important;
    --bs-table-color: #f1f5f9 !important;
    --bs-table-border-color: #334155 !important;
    --bs-table-striped-bg: #172033 !important;
    --bs-table-hover-bg: #26354d !important;
    --bs-table-hover-color: #ffffff !important;
    background-color: #1e293b !important;
    color: #f1f5f9 !important;
}
html.dark-mode .table > :not(caption) > * > * {
    background-color: #1e293b !important;
    color: #f1f5f9 !important;
    border-color: #334155 !important;
}
html.dark-mode .table-light > tr > th,
html.dark-mode .table thead th {
    background-color: #0f172a !important;
    color: #cbd5e1 !important;
}
html.dark-mode .table-hover tbody tr:hover > * {
    background-color: #26354d !important;
    color: #ffffff !important;
}
html.dark-mode .form-control, html.dark-mode .form-select {
    background-color: #0f172a !important;
    color: #f8fafc !important;
    border-color: #475569 !important;
}
html.dark-mode .border, html.dark-mode .border-top, html.dark-mode .border-bottom {
    border-color: #334155 !important;
}
</style>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// 1. Dark / Light Mode Controller
window.ccToggleTheme = function() {
    var isDark = document.documentElement.classList.toggle('dark-mode');
    localStorage.setItem('cc_theme', isDark ? 'dark' : 'light');
    var ic = document.getElementById('themeIcon');
    if (ic) {
        ic.className = isDark ? 'fa-solid fa-sun text-warning' : 'fa-solid fa-moon';
    }
};

if (localStorage.getItem('cc_theme') === 'dark') {
    document.documentElement.classList.add('dark-mode');
    var initIc = document.getElementById('themeIcon');
    if (initIc) initIc.className = 'fa-solid fa-sun text-warning';
}

// 2. Comprehensive Phrase & Word Dictionary (Pure ASCII Unicode Escapes)
window.ccPhrasePairs = [
    ["Official Digital Grievance Portal", "\u0985\u09ab\u09bf\u09b6\u09bf\u09df\u09be\u09b2 \u09a1\u09bf\u099c\u09bf\u099f\u09be\u09b2 \u0985\u09ad\u09bf\u09af\u09cb\u0997 \u09aa\u09cb\u09b0\u09cd\u099f\u09be\u09b2"],
    ["Transparent & Fast Institutional Resolution", "\u09b8\u09cd\u09ac\u099a\u09cd\u099b \u0993 \u09a6\u09cd\u09b0\u09c1\u09a4 \u09aa\u09cd\u09b0\u09be\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8\u09bf\u0995 \u09b8\u09ae\u09be\u09a7\u09be\u09a8"],
    ["Sign In to Lodge Complaint", "\u0985\u09ad\u09bf\u09af\u09cb\u0997 \u09a6\u09be\u0996\u09bf\u09b2 \u0995\u09b0\u09a4\u09c7 \u09b2\u0997 \u0987\u09a8 \u0995\u09b0\u09c1\u09a8"],
    ["Lodge New Complaint", "\u09a8\u09a4\u09c1\u09a8 \u0985\u09ad\u09bf\u09af\u09cb\u0997 \u09a6\u09be\u0996\u09bf\u09b2 \u0995\u09b0\u09c1\u09a8"],
    ["Explore Public Board", "\u09aa\u09be\u09ac\u09b2\u09bf\u0995 \u09ac\u09cb\u09b0\u09cd\u09a1 \u09a6\u09c7\u0996\u09c1\u09a8"],
    ["Total Grievances Lodged", "\u09ae\u09cb\u099f \u09a6\u09be\u0996\u09bf\u09b2\u0995\u09c3\u09a4 \u0985\u09ad\u09bf\u09af\u09cb\u0997"],
    ["Resolved Cases", "\u09b8\u09ae\u09be\u09a7\u09be\u09a8\u0995\u09c3\u09a4 \u0985\u09ad\u09bf\u09af\u09cb\u0997"],
    ["Registered Institutions", "\u09a8\u09bf\u09ac\u09a8\u09cd\u09a7\u09bf\u09a4 \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8"],
    ["How ComplaintCare Works", "ComplaintCare \u0995\u09c0\u09ad\u09be\u09ac\u09c7 \u0995\u09be\u099c \u0995\u09b0\u09c7"],
    ["1. Create Your Account", "\u09e7. \u0986\u09aa\u09a8\u09be\u09b0 \u0985\u09cd\u09af\u09be\u0995\u09be\u0989\u09a8\u09cd\u099f \u09a4\u09c8\u09b0\u09bf \u0995\u09b0\u09c1\u09a8"],
    ["2. Submit with Priority & Evidence", "\u09e8. \u0985\u0997\u09cd\u09b0\u09be\u09a7\u09bf\u0995\u09be\u09b0 \u0993 \u09aa\u09cd\u09b0\u09ae\u09be\u09a3\u09b8\u09b9 \u099c\u09ae\u09be \u09a6\u09bf\u09a8"],
    ["3. Track & Rate Resolution", "\u09e9. \u099f\u09cd\u09b0\u09cd\u09af\u09be\u0995 \u0993 \u09b8\u09ae\u09be\u09a7\u09be\u09a8 \u09ae\u09c2\u09b2\u09cd\u09af\u09be\u09df\u09a8 \u0995\u09b0\u09c1\u09a8"],
    ["Complaint Submission Form", "\u0985\u09ad\u09bf\u09af\u09cb\u0997 \u09a6\u09be\u0996\u09bf\u09b2 \u09ab\u09b0\u09ae"],
    ["Target Institution Name", "\u09b8\u0982\u09b6\u09cd\u09b2\u09bf\u09b7\u09cd\u099f \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8\u09c7\u09b0 \u09a8\u09be\u09ae"],
    ["Target Institution", "\u09b8\u0982\u09b6\u09cd\u09b2\u09bf\u09b7\u09cd\u099f \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8"],
    ["Sub-Department", "\u0989\u09aa-\u09ac\u09bf\u09ad\u09be\u0997"],
    ["Complaint Subject / Title", "\u0985\u09ad\u09bf\u09af\u09cb\u0997\u09c7\u09b0 \u09ac\u09bf\u09b7\u09df / \u09b6\u09bf\u09b0\u09cb\u09a8\u09be\u09ae"],
    ["Urgency / Priority Level", "\u099c\u09b0\u09c1\u09b0\u09bf \u0985\u09ac\u09b8\u09cd\u09a5\u09be / \u0985\u0997\u09cd\u09b0\u09be\u09a7\u09bf\u0995\u09be\u09b0"],
    ["Detailed Description", "\u09ac\u09bf\u09b8\u09cd\u09a4\u09be\u09b0\u09bf\u09a4 \u09ac\u09bf\u09ac\u09b0\u09a3"],
    ["Submit Formal Complaint", "\u0986\u09a8\u09c1\u09b7\u09cd\u09a0\u09be\u09a8\u09bf\u0995 \u0985\u09ad\u09bf\u09af\u09cb\u0997 \u099c\u09ae\u09be \u09a6\u09bf\u09a8"],
    ["My Submitted Complaints", "\u0986\u09ae\u09be\u09b0 \u099c\u09ae\u09be\u0995\u09c3\u09a4 \u0985\u09ad\u09bf\u09af\u09cb\u0997\u09b8\u09ae\u09c2\u09b9"],
    ["Administrative Console", "\u09aa\u09cd\u09b0\u09b6\u09be\u09b8\u09a8\u09bf\u0995 \u0995\u09a8\u09b8\u09cb\u09b2"],
    ["Total Complaints", "\u09ae\u09cb\u099f \u0985\u09ad\u09bf\u09af\u09cb\u0997"],
    ["Pending Review", "\u09aa\u09b0\u09cd\u09af\u09be\u09b2\u09cb\u099a\u09a8\u09be\u09b0 \u0985\u09aa\u09c7\u0995\u09cd\u09b7\u09be\u09df"],
    ["Closed (Resolved/Rejected)", "\u09a8\u09bf\u09b7\u09cd\u09aa\u09a4\u09cd\u09a4\u09bf\u0995\u09c3\u09a4"],
    ["Resolution Overview Chart", "\u09b8\u09ae\u09be\u09a7\u09be\u09a8 \u09aa\u09b0\u09bf\u09b8\u0982\u0996\u09cd\u09af\u09be\u09a8 \u099a\u09be\u09b0\u09cd\u099f"],
    ["Public Complaints Board", "\u09aa\u09be\u09ac\u09b2\u09bf\u0995 \u0985\u09ad\u09bf\u09af\u09cb\u0997 \u09ac\u09cb\u09b0\u09cd\u09a1"],
    ["Top Responsive Institutions", "\u09b6\u09c0\u09b0\u09cd\u09b7 \u09b8\u09be\u09dc\u09be\u09a6\u09be\u09a8\u0995\u09be\u09b0\u09c0 \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8\u09b8\u09ae\u09c2\u09b9"],
    ["Track Grievance Status", "\u0985\u09ad\u09bf\u09af\u09cb\u0997\u09c7\u09b0 \u0985\u09ac\u09b8\u09cd\u09a5\u09be \u099f\u09cd\u09b0\u09cd\u09af\u09be\u0995 \u0995\u09b0\u09c1\u09a8"],
    ["Manage System & Users", "\u09b8\u09bf\u09b8\u09cd\u099f\u09c7\u09ae \u0993 \u0987\u0989\u099c\u09be\u09b0 \u09aa\u09b0\u09bf\u099a\u09be\u09b2\u09a8\u09be"],
    ["Add Category / Institution", "\u0995\u09cd\u09af\u09be\u099f\u09be\u0997\u09b0\u09bf / \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8 \u09af\u09cb\u0997 \u0995\u09b0\u09c1\u09a8"],
    ["Public Complaints", "\u09aa\u09be\u09ac\u09b2\u09bf\u0995 \u0985\u09ad\u09bf\u09af\u09cb\u0997\u09b8\u09ae\u09c2\u09b9"],
    ["Public Registry", "\u09aa\u09be\u09ac\u09b2\u09bf\u0995 \u09b0\u09c7\u099c\u09bf\u09b8\u09cd\u099f\u09cd\u09b0\u09bf"],
    ["Track Status", "\u0985\u09ac\u09b8\u09cd\u09a5\u09be \u099f\u09cd\u09b0\u09cd\u09af\u09be\u0995 \u0995\u09b0\u09c1\u09a8"],
    ["My Dashboard", "\u0986\u09ae\u09be\u09b0 \u09a1\u09cd\u09af\u09be\u09b6\u09ac\u09cb\u09b0\u09cd\u09a1"],
    ["Admin Panel", "\u0985\u09cd\u09af\u09be\u09a1\u09ae\u09bf\u09a8 \u09aa\u09cd\u09af\u09be\u09a8\u09c7\u09b2"],
    ["Change Password", "\u09aa\u09be\u09b8\u0993\u09df\u09be\u09b0\u09cd\u09a1 \u09aa\u09b0\u09bf\u09ac\u09b0\u09cd\u09a4\u09a8"],
    ["Export CSV", "\u09b8\u09bf\u098f\u09b8\u09ad\u09bf \u098f\u0995\u09cd\u09b8\u09aa\u09cb\u09b0\u09cd\u099f"],
    ["All Institutions", "\u09b8\u0995\u09b2 \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8"],
    ["My Institution Only", "\u09b6\u09c1\u09a7\u09c1 \u0986\u09ae\u09be\u09b0 \u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8"],
    ["Submit New", "\u09a8\u09a4\u09c1\u09a8 \u0985\u09ad\u09bf\u09af\u09cb\u0997"],
    ["Register Now", "\u098f\u0996\u09a8\u0987 \u09a8\u09bf\u09ac\u09a8\u09cd\u09a7\u09a8 \u0995\u09b0\u09c1\u09a8"],
    ["Account Login", "\u0985\u09cd\u09af\u09be\u0995\u09be\u0989\u09a8\u09cd\u099f \u09b2\u0997\u0987\u09a8"],
    ["Tracking ID", "\u099f\u09cd\u09b0\u09cd\u09af\u09be\u0995\u09bf\u0982 \u0986\u0987\u09a1\u09bf"],
    ["Complaint Title", "\u0985\u09ad\u09bf\u09af\u09cb\u0997\u09c7\u09b0 \u09b6\u09bf\u09b0\u09cb\u09a8\u09be\u09ae"],
    ["In Progress", "\u099a\u09b2\u09ae\u09be\u09a8"],
    ["Sign Out", "\u09b2\u0997 \u0986\u0989\u099f"],
    ["Sign In", "\u09b2\u0997 \u0987\u09a8"],
    ["Register", "\u09a8\u09bf\u09ac\u09a8\u09cd\u09a7\u09a8"],
    ["Category", "\u0995\u09cd\u09af\u09be\u099f\u09be\u0997\u09b0\u09bf"],
    ["Institution", "\u09aa\u09cd\u09b0\u09a4\u09bf\u09b7\u09cd\u09a0\u09be\u09a8"],
    ["Complainant", "\u0985\u09ad\u09bf\u09af\u09cb\u0997\u0995\u09be\u09b0\u09c0"],
    ["Priority", "\u0985\u0997\u09cd\u09b0\u09be\u09a7\u09bf\u0995\u09be\u09b0"],
    ["Status", "\u0985\u09ac\u09b8\u09cd\u09a5\u09be"],
    ["Rating", "\u09b0\u09c7\u099f\u09bf\u0982"],
    ["Action", "\u09aa\u09a6\u0995\u09cd\u09b7\u09c7\u09aa"],
    ["Pending", "\u0985\u09aa\u09c7\u0995\u09cd\u09b7\u09ae\u09be\u09a8"],
    ["Resolved", "\u09b8\u09ae\u09be\u09a7\u09be\u09a8\u0995\u09c3\u09a4"],
    ["Rejected", "\u09ac\u09be\u09a4\u09bf\u09b2\u0995\u09c3\u09a4"],
    ["Search", "\u0996\u09c1\u0981\u099c\u09c1\u09a8"],
    ["Save", "\u09b8\u0982\u09b0\u0995\u09cd\u09b7\u09a3 \u0995\u09b0\u09c1\u09a8"],
    ["Home", "\u09b9\u09cb\u09ae"]
];

window.ccOriginalNodes = new WeakMap();

window.ccRunTranslate = function(toBangla) {
    var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, null, false);
    var node;
    while ((node = walker.nextNode())) {
        var parent = node.parentElement;
        if (!parent || parent.closest('#ccFloatingControls') || parent.tagName === 'SCRIPT' || parent.tagName === 'STYLE') {
            continue;
        }

        if (toBangla) {
            if (!window.ccOriginalNodes.has(node)) {
                window.ccOriginalNodes.set(node, node.nodeValue);
            }
            var updated = window.ccOriginalNodes.get(node);
            for (var i = 0; i < window.ccPhrasePairs.length; i++) {
                var enStr = window.ccPhrasePairs[i][0];
                var bnStr = window.ccPhrasePairs[i][1];
                if (updated.indexOf(enStr) !== -1) {
                    updated = updated.split(enStr).join(bnStr);
                }
            }
            node.nodeValue = updated;
        } else {
            if (window.ccOriginalNodes.has(node)) {
                node.nodeValue = window.ccOriginalNodes.get(node);
            }
        }
    }

    var lbl = document.getElementById('langLabel');
    if (lbl) {
        lbl.textContent = toBangla ? 'Switch to EN' : 'Switch to BN';
    }
};

window.ccToggleLang = function() {
    var current = localStorage.getItem('cc_lang') || 'en';
    var next = (current === 'bn') ? 'en' : 'bn';
    localStorage.setItem('cc_lang', next);
    window.ccRunTranslate(next === 'bn');
};

if (localStorage.getItem('cc_lang') === 'bn') {
    window.ccRunTranslate(true);
}
</script>

</body>
</html>