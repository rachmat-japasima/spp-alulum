<aside id="app-sidebar" class="sidebar" aria-label="Sidebar navigation">
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-logo" aria-label="SPP Al Ulum Terpadu - Dashboard">
            <img src="{{ url('/assets/img/global/logo.png') }}" alt="SPP Al Ulum Terpadu"
                class="sidebar-logo-img sidebar-logo-full">
            <img src="{{ url('/assets/img/global/logo-emblem.png') }}" alt=""
                class="sidebar-logo-img sidebar-logo-emblem" aria-hidden="true">
        </a>

        <button type="button" id="sidebar-toggle" class="sidebar-toggle" aria-controls="app-sidebar"
            aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2" stroke="currentColor" stroke-width="2" />
                <path d="M9 4V20" stroke="currentColor" stroke-width="2" />
            </svg>
        </button>

        <button type="button" id="sidebar-close" class="sidebar-close" aria-controls="app-sidebar"
            aria-label="Close navigation menu" title="Close navigation menu">
            <img src="{{ url('/assets/img/global/navbar-times.svg') }}" alt="" aria-hidden="true">
        </button>
    </div>

    <div class="sidebar-scroll">
        <h5 class="sidebar-title">Daily Use</h5>

        <a href="{{ route('dashboard') }}" class="sidebar-item {{ request()->is('dashboard') ? 'active' : '' }}"
            aria-label="Dashboard" title="Dashboard">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M21 14H14V21H21V14Z" stroke="white" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" />
                <path d="M10 14H3V21H10V14Z" stroke="white" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" />
                <path d="M21 3H14V10H21V3Z" stroke="white" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round" />
                <path d="M10 3H3V10H10V3Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>

            <span>Dashboard</span>
        </a>

        <a href="{{ route('transactions.index') }}"
            class="sidebar-item {{ request()->is('dashboard/transactions*') ? 'active' : '' }}"
            aria-label="{{ Auth::user()->roles == 'User' ? 'Transaksi Siswa' : 'Pembayaran' }}"
            title="{{ Auth::user()->roles == 'User' ? 'Transaksi Siswa' : 'Pembayaran' }}">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="feather feather-credit-card">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                <line x1="1" y1="10" x2="23" y2="10"></line>
            </svg>
            <span>{{ Auth::user()->roles == 'User' ? 'Transaksi Siswa' : 'Pembayaran' }}</span>
        </a>

        <a href="{{ route('spmb.index') }}" class="sidebar-item {{ request()->is('dashboard/spmb*') ? 'active' : '' }}"
            aria-label="SPMB" title="SPMB">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="feather feather-user-plus">
                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="8.5" cy="7" r="4"></circle>
                <line x1="20" y1="8" x2="20" y2="14"></line>
                <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            <span>SPMB</span>
        </a>

        @php
            $reportActive = request()->is('dashboard/report*');
        @endphp
        <div class="sidebar-group {{ $reportActive ? 'is-open' : '' }}">
            <button type="button" class="sidebar-group-toggle sidebar-title"
                aria-expanded="{{ $reportActive ? 'true' : 'false' }}" aria-controls="sidebar-report-items">
                <span>Report</span>
                <svg class="sidebar-group-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none"
                    aria-hidden="true">
                    <path d="M6 9L12 15L18 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
            </button>

            <div id="sidebar-report-items" class="sidebar-group-items">
                <form action="{{ route('reports.arrears') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="date" value="{{ \Carbon\Carbon::today()->format('n') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/arrears') ? 'active' : '' }}"
                        aria-label="Laporan Tunggakan" title="Laporan Tunggakan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Tunggakan</span>
                    </button>
                </form>

                <form action="{{ route('reports.discount') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="potongan" value="full">
                    <input type="hidden" name="startDate" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                    <input type="hidden" name="endDate" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/discount') ? 'active' : '' }}"
                        aria-label="Laporan Potongan" title="Laporan Potongan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Potongan</span>
                    </button>
                </form>

                <form action="{{ route('reports.daily') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="date" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/daily') ? 'active' : '' }}"
                        aria-label="Laporan Harian" title="Laporan Harian">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Harian</span>
                    </button>
                </form>

                <form action="{{ route('reports.monthly') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="date" value="{{ \Carbon\Carbon::today()->format('Y-m') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/monthly') ? 'active' : '' }}"
                        aria-label="Laporan Bulanan" title="Laporan Bulanan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Bulanan</span>
                    </button>
                </form>

                <form action="{{ route('reports.semester') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="semester" value="Ganjil">
                    <input type="hidden" name="date" value="{{ \Carbon\Carbon::today()->format('Y') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/semester') ? 'active' : '' }}"
                        aria-label="Laporan Semester" title="Laporan Semester">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Semester</span>
                    </button>
                </form>

                <form action="{{ route('reports.yearly') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="date" value="{{ \Carbon\Carbon::today()->format('Y') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/yearly') ? 'active' : '' }}"
                        aria-label="Laporan Tahunan" title="Laporan Tahunan">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Tahunan</span>
                    </button>
                </form>

                <form action="{{ route('reports.schoolYear') }}" method="POST">
                    @csrf
                    <input type="hidden" name="tingkat" value="full">
                    <input type="hidden" name="date" value="{{ date('Y', strtotime('-1 year')) }}/{{ date('Y') }}">
                    <button type="submit"
                        class="sidebar-item {{ request()->is('dashboard/report/schoolYear') ? 'active' : '' }}"
                        aria-label="Laporan Tahun Ajaran" title="Laporan Tahun Ajaran">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            class="feather feather-file-text">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Laporan Tahun Ajaran</span>
                    </button>
                </form>
            </div>
        </div>

        @if (Auth::user()->roles == 'Admin')
            <h5 class="sidebar-title">Master Data</h5>

            <a href="{{ route('students.index') }}"
                class="sidebar-item {{ request()->is('dashboard/students*') ? 'active' : '' }}"
                aria-label="Data Siswa" title="Data Siswa">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="#ABB3C4" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                </svg>

                <span>Data Siswa</span>
            </a>

            <a href="{{ route('discount.index') }}"
                class="sidebar-item {{ request()->is('dashboard/discount*') ? 'active' : '' }}"
                aria-label="Data Potongan" title="Data Potongan">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-percent">
                    <line x1="19" y1="5" x2="5" y2="19"></line>
                    <circle cx="6.5" cy="6.5" r="2.5"></circle>
                    <circle cx="17.5" cy="17.5" r="2.5"></circle>
                </svg>

                <span>Data Potongan</span>
            </a>

            <a href="{{ route('fees.index') }}"
                class="sidebar-item {{ request()->is('dashboard/fees*') ? 'active' : '' }}"
                aria-label="Data Biaya" title="Data Biaya">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 1V23" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                    <path
                        d="M17 5H9.5C8.57174 5 7.6815 5.36875 7.02513 6.02513C6.36875 6.6815 6 7.57174 6 8.5C6 9.42826 6.36875 10.3185 7.02513 10.9749C7.6815 11.6313 8.57174 12 9.5 12H14.5C15.4283 12 16.3185 12.3687 16.9749 13.0251C17.6313 13.6815 18 14.5717 18 15.5C18 16.4283 17.6313 17.3185 16.9749 17.9749C16.3185 18.6313 15.4283 19 14.5 19H6"
                        stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <span>Data Biaya</span>
            </a>

            <a href="{{ route('schoolYears.index') }}"
                class="sidebar-item {{ request()->is('dashboard/schoolYears*') ? 'active' : '' }}"
                aria-label="Data Tahun" title="Data Tahun">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-calendar">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>Data Tahun</span>
            </a>
        @endif

        @if (Auth::user()->roles == 'Super Admin')
            <h5 class="sidebar-title">Master Data</h5>

            <a href="{{ route('students.index') }}"
                class="sidebar-item {{ request()->is('dashboard/students*') ? 'active' : '' }}"
                aria-label="Data Siswa" title="Data Siswa">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                    stroke="#ABB3C4" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                </svg>

                <span>Data Siswa</span>
            </a>

            <a href="{{ route('discount.index') }}"
                class="sidebar-item {{ request()->is('dashboard/discount*') ? 'active' : '' }}"
                aria-label="Data Potongan" title="Data Potongan">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-percent">
                    <line x1="19" y1="5" x2="5" y2="19"></line>
                    <circle cx="6.5" cy="6.5" r="2.5"></circle>
                    <circle cx="17.5" cy="17.5" r="2.5"></circle>
                </svg>

                <span>Data Potongan</span>
            </a>

            <a href="{{ route('fees.index') }}"
                class="sidebar-item {{ request()->is('dashboard/fees*') ? 'active' : '' }}"
                aria-label="Data Biaya" title="Data Biaya">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 1V23" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                    <path
                        d="M17 5H9.5C8.57174 5 7.6815 5.36875 7.02513 6.02513C6.36875 6.6815 6 7.57174 6 8.5C6 9.42826 6.36875 10.3185 7.02513 10.9749C7.6815 11.6313 8.57174 12 9.5 12H14.5C15.4283 12 16.3185 12.3687 16.9749 13.0251C17.6313 13.6815 18 14.5717 18 15.5C18 16.4283 17.6313 17.3185 16.9749 17.9749C16.3185 18.6313 15.4283 19 14.5 19H6"
                        stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <span>Data Biaya</span>
            </a>

            <a href="{{ route('schoolYears.index') }}"
                class="sidebar-item {{ request()->is('dashboard/schoolYears*') ? 'active' : '' }}"
                aria-label="Data Tahun" title="Data Tahun">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-calendar">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>Data Tahun</span>
            </a>

            <a href="{{ route('user.table') }}"
                class="sidebar-item {{ request()->is('dashboard/users*') ? 'active' : '' }}"
                aria-label="Data Pengguna" title="Data Pengguna">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-key">
                    <path
                        d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4">
                    </path>
                </svg>
                <span>Data Pengguna</span>
            </a>
        @endif

        <h5 class="sidebar-title">Others</h5>

        @if (Auth::user()->roles == 'Super Admin' || Auth::user()->roles == 'Admin')
            <a href="{{ route('broadcast.index') }}"
                class="sidebar-item {{ request()->is('dashboard/broadcast*') ? 'active' : '' }}"
                aria-label="Pesan Broadcast" title="Pesan Broadcast">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                    fill="none" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                    class="feather feather-message-square">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>

                <span>Pesan Broadcast</span>
            </a>

            <a href="{{ route('settings.index') }}"
                class="sidebar-item {{ request()->is('dashboard/settings*') ? 'active' : '' }}"
                aria-label="Settings" title="Settings">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                        stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path
                        d="M19.4 15C19.2669 15.3016 19.2272 15.6362 19.286 15.9606C19.3448 16.285 19.4995 16.5843 19.73 16.82L19.79 16.88C19.976 17.0657 20.1235 17.2863 20.2241 17.5291C20.3248 17.7719 20.3766 18.0322 20.3766 18.295C20.3766 18.5578 20.3248 18.8181 20.2241 19.0609C20.1235 19.3037 19.976 19.5243 19.79 19.71C19.6043 19.896 19.3837 20.0435 19.1409 20.1441C18.8981 20.2448 18.6378 20.2966 18.375 20.2966C18.1122 20.2966 17.8519 20.2448 17.6091 20.1441C17.3663 20.0435 17.1457 19.896 16.96 19.71L16.9 19.65C16.6643 19.4195 16.365 19.2648 16.0406 19.206C15.7162 19.1472 15.3816 19.1869 15.08 19.32C14.7842 19.4468 14.532 19.6572 14.3543 19.9255C14.1766 20.1938 14.0813 20.5082 14.08 20.83V21C14.08 21.5304 13.8693 22.0391 13.4942 22.4142C13.1191 22.7893 12.6104 23 12.08 23C11.5496 23 11.0409 22.7893 10.6658 22.4142C10.2907 22.0391 10.08 21.5304 10.08 21V20.91C10.0723 20.579 9.96512 20.258 9.77251 19.9887C9.5799 19.7194 9.31074 19.5143 9 19.4C8.69838 19.2669 8.36381 19.2272 8.03941 19.286C7.71502 19.3448 7.41568 19.4995 7.18 19.73L7.12 19.79C6.93425 19.976 6.71368 20.1235 6.47088 20.2241C6.22808 20.3248 5.96783 20.3766 5.705 20.3766C5.44217 20.3766 5.18192 20.3248 4.93912 20.2241C4.69632 20.1235 4.47575 19.976 4.29 19.79C4.10405 19.6043 3.95653 19.3837 3.85588 19.1409C3.75523 18.8981 3.70343 18.6378 3.70343 18.375C3.70343 18.1122 3.75523 17.8519 3.85588 17.6091C3.95653 17.3663 4.10405 17.1457 4.29 16.96L4.35 16.9C4.58054 16.6643 4.73519 16.365 4.794 16.0406C4.85282 15.7162 4.81312 15.3816 4.68 15.08C4.55324 14.7842 4.34276 14.532 4.07447 14.3543C3.80618 14.1766 3.49179 14.0813 3.17 14.08H3C2.46957 14.08 1.96086 13.8693 1.58579 13.4942C1.21071 13.1191 1 12.6104 1 12.08C1 11.5496 1.21071 11.0409 1.58579 10.6658C1.96086 10.2907 2.46957 10.08 3 10.08H3.09C3.42099 10.0723 3.742 9.96512 4.0113 9.77251C4.28059 9.5799 4.48572 9.31074 4.6 9C4.73312 8.69838 4.77282 8.36381 4.714 8.03941C4.65519 7.71502 4.50054 7.41568 4.27 7.18L4.21 7.12C4.02405 6.93425 3.87653 6.71368 3.77588 6.47088C3.67523 6.22808 3.62343 5.96783 3.62343 5.705C3.62343 5.44217 3.67523 5.18192 3.77588 4.93912C3.87653 4.69632 4.02405 4.47575 4.21 4.29C4.39575 4.10405 4.61632 3.95653 4.85912 3.85588C5.10192 3.75523 5.36217 3.70343 5.625 3.70343C5.88783 3.70343 6.14808 3.75523 6.39088 3.85588C6.63368 3.95653 6.85425 4.10405 7.04 4.29L7.1 4.35C7.33568 4.58054 7.63502 4.73519 7.95941 4.794C8.28381 4.85282 8.61838 4.81312 8.92 4.68H9C9.29577 4.55324 9.54802 4.34276 9.72569 4.07447C9.90337 3.80618 9.99872 3.49179 10 3.17V3C10 2.46957 10.2107 1.96086 10.5858 1.58579C10.9609 1.21071 11.4696 1 12 1C12.5304 1 13.0391 1.21071 13.4142 1.58579C13.7893 1.96086 14 2.46957 14 3V3.09C14.0013 3.41179 14.0966 3.72618 14.2743 3.99447C14.452 4.26276 14.7042 4.47324 15 4.6C15.3016 4.73312 15.6362 4.77282 15.9606 4.714C16.285 4.65519 16.5843 4.50054 16.82 4.27L16.88 4.21C17.0657 4.02405 17.2863 3.87653 17.5291 3.77588C17.7719 3.67523 18.0322 3.62343 18.295 3.62343C18.5578 3.62343 18.8181 3.67523 19.0609 3.77588C19.3037 3.87653 19.5243 4.02405 19.71 4.21C19.896 4.39575 20.0435 4.61632 20.1441 4.85912C20.2448 5.10192 20.2966 5.36217 20.2966 5.625C20.2966 5.88783 20.2448 6.14808 20.1441 6.39088C20.0435 6.63368 19.896 6.85425 19.71 7.04L19.65 7.1C19.4195 7.33568 19.2648 7.63502 19.206 7.95941C19.1472 8.28381 19.1869 8.61838 19.32 8.92V9C19.4468 9.29577 19.6572 9.54802 19.9255 9.72569C20.1938 9.90337 20.5082 9.99872 20.83 10H21C21.5304 10 22.0391 10.2107 22.4142 10.5858C22.7893 10.9609 23 11.4696 23 12C23 12.5304 22.7893 13.0391 22.4142 13.4142C22.0391 13.7893 21.5304 14 21 14H20.91C20.5882 14.0013 20.2738 14.0966 20.0055 14.2743C19.7372 14.452 19.5268 14.7042 19.4 15V15Z"
                        stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <span>Settings</span>
            </a>
        @endif
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="sidebar-user-avatar" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
            <div class="sidebar-user-text">
                <div class="sidebar-user-name" title="{{ Auth::user()->name }}">{{ Auth::user()->name }}</div>
                <div class="sidebar-user-role">{{ Auth::user()->roles }}</div>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="sidebar-logout-form">
            @csrf
            <button type="submit" class="sidebar-item sidebar-logout" aria-label="Logout" title="Logout">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 17L21 12L16 7" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                    <path d="M21 12H9" stroke="#ABB3C4" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                    <path
                        d="M9 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H9"
                        stroke="#ABB3C4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>

                <span>Logout</span>
            </button>
        </form>
    </div>
</aside>
