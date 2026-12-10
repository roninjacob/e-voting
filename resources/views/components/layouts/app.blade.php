<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'CICS E-Voting' }} — CICS E-Voting</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
    @stack('styles')
</head>
<body class="app-page app-dashboard{{ auth()->check() && !auth()->user()->isElectionManager() && request()->routeIs('dashboard', 'voter.elections') ? ' student-dashboard-page' : '' }}{{ auth()->check() && auth()->user()->isElectionManager() && request()->routeIs('dashboard') ? ' admin-dashboard-page' : '' }}{{ auth()->check() && request()->routeIs('profile.edit') ? ' profile-dashboard-page' : '' }}">
<a class="app-skip-link" href="#main-content">Skip to content</a>

<!-- ── Top Banner ── -->
<header class="top-banner app-banner">
    <div class="app-brand">
      <div class="logos-group">
        <img src="{{ asset('assets/img/batstate-logo-seal.png') }}" class="logo logo--university" alt="Batangas State University">
        <img src="{{ asset('assets/img/cics-logo.png') }}" class="logo" alt="CICS" onerror="this.style.display='none'">
      </div>
      <div class="app-brand-title"><strong>BatStateU ARASOF</strong><span>College of Informatics and Computing Sciences</span></div>
    </div>
    <div class="app-header-actions">
        @auth
        <div class="app-notification-center" id="appNotificationCenter"
             data-feed-url="{{ route('notifications.index') }}"
             data-mark-all-url="{{ route('notifications.read-all') }}"
             data-read-url-template="{{ route('notifications.read', ['notificationId' => '__NOTIFICATION_ID__']) }}">
            <button type="button" class="app-notification-toggle" id="appNotificationToggle" aria-expanded="false" aria-controls="appNotificationPanel" aria-label="Notifications">
                <i class="bi bi-bell" aria-hidden="true"></i>
                <span class="app-notification-count" id="appNotificationCount" hidden></span>
            </button>
            <div class="app-notification-backdrop" id="appNotificationBackdrop" hidden></div>
            <section class="app-notification-panel" id="appNotificationPanel" role="dialog" aria-modal="true" aria-labelledby="appNotificationTitle" tabindex="-1" hidden>
                <header class="app-notification-panel-head">
                    <div><strong id="appNotificationTitle">Notifications</strong><span id="appNotificationSummary">Recent system updates</span></div>
                    <div class="app-notification-head-actions">
                        <button type="button" class="app-notification-mark-all" id="appNotificationMarkAll">Mark all as read</button>
                        <button type="button" class="app-notification-close" id="appNotificationClose" aria-label="Close notifications"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                    </div>
                </header>
                <div class="app-notification-list" id="appNotificationList" aria-live="polite">
                    <p class="app-notification-empty">Loading notifications…</p>
                </div>
                <footer class="app-notification-panel-foot">Updates refresh automatically.</footer>
            </section>
        </div>
        <span class="app-role-pill">
            <span aria-hidden="true"></span>
            @if(auth()->user()->isElectionManager())
                {{ ucfirst(auth()->user()->role) }} workspace
            @else
                Student workspace
            @endif
        </span>
        <img src="{{ asset('assets/img/student-council-logo.png') }}" class="logo" alt="CICS Student Council">
        <button type="button" class="app-nav-toggle" id="navToggle" aria-controls="appSidebar" aria-expanded="false" aria-label="Open navigation"><i class="bi bi-list" aria-hidden="true"></i></button>
        @endauth
    </div>
</header>

<!-- ── App Layout ── -->
<div class="app-layout">

    @auth
    <!-- ── Sidebar ── -->
    <aside class="sidebar" id="appSidebar" aria-label="Workspace navigation">
        <a class="sidebar-user-link" href="{{ route('profile.edit') }}" aria-label="Open My Profile">
        <div class="sidebar-user">
            <div class="cics-badge">
                @if(auth()->user()->profile_photo_path)
                    <img class="app-user-avatar" src="{{ auth()->user()->profilePhotoUrl() }}" alt="">
                @else
                    <span class="app-user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                @endif
                <div>
                    <div class="welcome-name">{{ auth()->user()->name }}</div>
                    @if(auth()->user()->isElectionManager())
                        <div class="student-id">{{ ucfirst(auth()->user()->role) }} Account</div>
                    @else
                        <div class="student-id">Student ID: {{ auth()->user()->student_id ?: explode('@', auth()->user()->email)[0] }}</div>
                    @endif
                </div>
            </div>
        </div>
        </a>

        <nav class="sidebar-nav" aria-label="Main navigation">
            @if(auth()->user()->isElectionManager())
            <div class="nav-section">Election management</div>
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Election Overview
            </a>
            <a href="{{ route('admin.elections.index') }}" class="{{ request()->routeIs('admin.elections.*') ? 'active' : '' }}">
                <i class="bi bi-list-check"></i> Manage Elections
            </a>
            <a href="{{ route('admin.blocks.index') }}" class="{{ request()->routeIs('admin.blocks.*') ? 'active' : '' }}">
                <i class="bi bi-grid-3x3-gap"></i> Manage Blocks
            </a>
            <div class="nav-section">Voter</div>
            <a href="{{ route('admin.students.index') }}"> <i class="bi bi-people"></i> Student Verification</a>
            <a href="{{ route('admin.results.index') }}"> <i class="bi bi-bar-chart"></i> Election Results</a>
            <a href="{{ route('admin.audit-log.index') }}"> <i class="bi bi-journal-text"></i> Audit Log</a>
            @endif

            @unless(auth()->user()->isElectionManager())
                <a href="{{ route('voter.elections') }}" class="{{ request()->routeIs('voter.elections') ? 'active' : '' }}">
                    <i class="bi bi-clipboard2-check"></i> My dashboard
                </a>
            @endunless
            @unless(auth()->user()->isElectionManager())
                <a href="{{ route('voter.records') }}" class="{{ request()->routeIs('voter.records') ? 'active' : '' }}">
                    <i class="bi bi-receipt"></i> My Voting Record
                </a>
                <a href="{{ route('voter.results.index') }}" class="{{ request()->routeIs('voter.results.*') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart"></i> Election Results
                </a>
            @endunless

            <div class="nav-section">Account</div>
            <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i> My Profile
            </a>
            <form method="POST" action="{{ route('logout') }}" id="logoutForm">
                @csrf
                <a href="#" id="logoutTrigger" aria-haspopup="dialog" aria-controls="logoutConfirmModal">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </form>
        </nav>
        <div class="app-sidebar-note"><img src="{{ asset('assets/img/student-council-logo.png') }}" alt=""><strong>Your campus.<br>Your voice.</strong><span>Building our community,<br>one vote at a time.</span></div>
    </aside>
    @endauth

    <!-- ── Main Content ── -->
    <main class="main-content" id="main-content">
        @if($errors->any() || session()->has('success') || session()->has('status') || session()->has('error') || session()->has('warning'))
        <div class="flash-wrap">
            @if($errors->any())
            <div class="alert alert-danger" role="alert" tabindex="-1">
                <strong>Please check your entries.</strong>
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
            @endif
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-1"></i> {{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>
        @endif

        {{ $slot }}

        <footer class="app-content-footer">
            <span class="app-content-footer-brand">CICS E-Voting &middot; Batangas State University ARASOF Campus</span>
            <span>Leading Innovations. Transforming Lives. Building the Nation.</span>
        </footer>
    </main>

</div>

@auth
<div class="app-confirm-backdrop" id="logoutConfirmModal" hidden>
    <section class="app-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="logoutConfirmTitle" aria-describedby="logoutConfirmDescription" tabindex="-1">
        <span class="app-confirm-icon"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></span>
        <h2 id="logoutConfirmTitle">Log out?</h2>
        <p id="logoutConfirmDescription">Are you sure you want to end your session?</p>
        <div class="app-confirm-actions">
            <button type="button" class="app-confirm-button app-confirm-cancel" id="logoutCancel">No, stay</button>
            <button type="button" class="app-confirm-button app-confirm-accept" id="logoutAccept">Yes, log out</button>
        </div>
    </section>
</div>
@endauth

@include('components.action-confirmation-modal')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/confirmation-modal.js') }}?v={{ filemtime(public_path('assets/js/confirmation-modal.js')) }}" defer></script>
<script>
    const navToggle = document.getElementById('navToggle');
    const appSidebar = document.getElementById('appSidebar');
    if (navToggle && appSidebar) {
        navToggle.addEventListener('click', () => {
            document.body.classList.toggle('sidebar-open');
            const expanded = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', !expanded);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.body.classList.remove('sidebar-open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const notificationCenter = document.getElementById('appNotificationCenter');
    if (notificationCenter) {
        const notificationToggle = document.getElementById('appNotificationToggle');
        const notificationPanel = document.getElementById('appNotificationPanel');
        const notificationBackdrop = document.getElementById('appNotificationBackdrop');
        const notificationClose = document.getElementById('appNotificationClose');
        const notificationBadge = document.getElementById('appNotificationCount');
        const notificationList = document.getElementById('appNotificationList');
        const notificationSummary = document.getElementById('appNotificationSummary');
        const markAllButton = document.getElementById('appNotificationMarkAll');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        let latestNotifications = [];

        const setNotificationPanelOpen = (open) => {
            notificationPanel.hidden = !open;
            notificationBackdrop.hidden = !open;
            notificationToggle.setAttribute('aria-expanded', String(open));
            document.body.classList.toggle('notification-modal-open', open);
            if (open) {
                notificationClose.focus();
                refreshNotifications();
            } else {
                notificationToggle.focus();
            }
        };

        const iconByType = {
            student_registration: 'bi-person-plus',
            account_approved: 'bi-person-check',
            election_scheduled: 'bi-calendar-event',
            election_closed: 'bi-lock',
            results_published: 'bi-trophy',
            ballot_received: 'bi-check2-circle',
            reconciliation_review: 'bi-exclamation-triangle',
        };

        const setUnreadCount = (count) => {
            const safeCount = Math.max(0, Number(count) || 0);
            notificationBadge.hidden = safeCount === 0;
            notificationBadge.textContent = safeCount > 99 ? '99+' : String(safeCount);
            notificationToggle.setAttribute('aria-label', safeCount ? `Notifications, ${safeCount} unread` : 'Notifications');
            notificationSummary.textContent = safeCount ? `${safeCount} unread update${safeCount === 1 ? '' : 's'}` : 'You are all caught up';
            markAllButton.hidden = safeCount === 0;
        };

        const renderNotifications = (items) => {
            latestNotifications = Array.isArray(items) ? items : [];
            notificationList.replaceChildren();

            if (latestNotifications.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'app-notification-empty';
                empty.textContent = 'No notifications yet. New election and account updates will appear here.';
                notificationList.append(empty);
                return;
            }

            latestNotifications.forEach((item) => {
                const itemUrl = typeof item.url === 'string' ? new URL(item.url, window.location.href) : null;
                const row = itemUrl && itemUrl.origin === window.location.origin
                    ? document.createElement('a')
                    : document.createElement('button');
                row.className = `app-notification-item${item.is_read ? '' : ' is-unread'}`;
                if (row instanceof HTMLAnchorElement) row.href = itemUrl.href;
                else row.type = 'button';

                const personName = typeof item.related_user_name === 'string' ? item.related_user_name.trim() : '';
                let leadingMark;
                if (item.profile_photo_url || personName) {
                    leadingMark = document.createElement('span');
                    leadingMark.className = 'app-notification-avatar';
                    leadingMark.setAttribute('aria-hidden', 'true');
                    leadingMark.textContent = personName ? personName.charAt(0).toLocaleUpperCase() : '?';
                    if (item.profile_photo_url) {
                        const avatar = document.createElement('img');
                        avatar.src = item.profile_photo_url;
                        avatar.alt = '';
                        avatar.loading = 'lazy';
                        avatar.addEventListener('error', () => avatar.remove(), { once: true });
                        leadingMark.append(avatar);
                    }
                } else {
                    leadingMark = document.createElement('span');
                    leadingMark.className = 'app-notification-icon';
                    const icon = document.createElement('i');
                    icon.className = `bi ${iconByType[item.type] ?? 'bi-bell'}`;
                    icon.setAttribute('aria-hidden', 'true');
                    leadingMark.append(icon);
                }

                const copy = document.createElement('span');
                copy.className = 'app-notification-copy';
                const title = document.createElement('strong');
                title.textContent = item.title ?? 'System update';
                const message = document.createElement('span');
                message.textContent = item.message ?? '';
                const time = document.createElement('small');
                time.textContent = item.time ?? '';
                copy.append(title, message, time);

                row.append(leadingMark, copy);
                row.addEventListener('click', async (event) => {
                    if (row instanceof HTMLAnchorElement) event.preventDefault();
                    const destination = row instanceof HTMLAnchorElement ? row.href : null;
                    try {
                        const readUrl = notificationCenter.dataset.readUrlTemplate.replace('__NOTIFICATION_ID__', encodeURIComponent(item.id));
                        await fetch(readUrl, {
                            method: 'PATCH',
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        });
                    } catch (error) {
                        // Keep the notification link usable if marking it read is temporarily unavailable.
                    }
                    if (destination) window.location.assign(destination);
                    else refreshNotifications();
                });

                notificationList.append(row);
            });
        };

        const refreshNotifications = async () => {
            try {
                const response = await fetch(notificationCenter.dataset.feedUrl, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) return;
                const data = await response.json();
                setUnreadCount(data.unread_count);
                renderNotifications(data.notifications);
            } catch (error) {
                if (latestNotifications.length === 0) {
                    notificationList.replaceChildren();
                    const unavailable = document.createElement('p');
                    unavailable.className = 'app-notification-empty';
                    unavailable.textContent = 'Notifications are temporarily unavailable.';
                    notificationList.append(unavailable);
                }
            }
        };

        notificationToggle.addEventListener('click', () => {
            setNotificationPanelOpen(notificationPanel.hidden);
        });
        notificationClose.addEventListener('click', () => setNotificationPanelOpen(false));
        notificationBackdrop.addEventListener('click', () => setNotificationPanelOpen(false));

        markAllButton.addEventListener('click', async () => {
            try {
                await fetch(notificationCenter.dataset.markAllUrl, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                });
                refreshNotifications();
            } catch (error) {
                // The unread count will update on the next poll.
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !notificationPanel.hidden) {
                setNotificationPanelOpen(false);
            }
            if (event.key === 'Tab' && !notificationPanel.hidden) {
                const focusable = [...notificationPanel.querySelectorAll('button:not([hidden]), a[href], [tabindex="0"]')]
                    .filter((element) => !element.hasAttribute('disabled'));
                const first = focusable[0] ?? notificationClose;
                const last = focusable[focusable.length - 1] ?? notificationClose;
                if (event.shiftKey && (document.activeElement === first || !notificationPanel.contains(document.activeElement))) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && (document.activeElement === last || !notificationPanel.contains(document.activeElement))) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        refreshNotifications();
        window.setInterval(refreshNotifications, 15000);
    }

    const logoutTrigger = document.getElementById('logoutTrigger');
    const logoutModal = document.getElementById('logoutConfirmModal');
    const logoutCancel = document.getElementById('logoutCancel');
    const logoutAccept = document.getElementById('logoutAccept');
    const logoutForm = document.getElementById('logoutForm');
    if (logoutTrigger && logoutModal && logoutCancel && logoutAccept && logoutForm) {
        const closeLogoutModal = () => {
            logoutModal.hidden = true;
            document.body.classList.remove('confirm-modal-open');
            logoutTrigger.focus();
        };

        logoutTrigger.addEventListener('click', (event) => {
            event.preventDefault();
            logoutModal.hidden = false;
            document.body.classList.add('confirm-modal-open');
            logoutCancel.focus();
        });
        logoutCancel.addEventListener('click', closeLogoutModal);
        logoutModal.addEventListener('click', (event) => {
            if (event.target === logoutModal) closeLogoutModal();
        });
        logoutAccept.addEventListener('click', () => logoutForm.requestSubmit());
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !logoutModal.hidden) closeLogoutModal();
            if (event.key === 'Tab' && !logoutModal.hidden) {
                const first = logoutCancel;
                const last = logoutAccept;
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }
</script>
@stack('scripts')
</body>
</html>
