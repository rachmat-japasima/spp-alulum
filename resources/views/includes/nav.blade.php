<div class="nav">
    <div class="d-flex justify-content-between align-items-center w-100 mb-3 mb-md-0">
        <div class="d-flex justify-content-start align-items-center">
            <button type="button" id="sidebar-open" class="sidebar-open" aria-controls="app-sidebar"
                aria-expanded="false" aria-label="Open navigation menu">
                <img src="{{ url('/assets/img/global/burger.svg') }}" alt="" aria-hidden="true">
            </button>
            <h2 class="nav-title">
                @if (isset($header))
                    {{ $header }}
                @endif
            </h2>
        </div>
        {{-- <button class="btn-notif d-block d-md-none"><img src="{{ url('/assets/img/global/bell.svg') }}" alt=""></button> --}}
    </div>

    <div class="d-flex justify-content-between align-items-center nav-input-container">
        {{-- <div class="nav-input-group">
            <input type="text" class="nav-input" placeholder="Search people, team, project">
            <button class="btn-nav-input"><img src="{{ url('/assets/img/global/search.svg')}}" alt="Search"></button>
        </div> --}}

        {{-- <button class="btn-notif d-none d-md-block"><img src="{{ url('/assets/img/global/bell.svg') }}" alt=""></button> --}}
        <a href="{{route('profile.edit')}}" class="btn btn-account d-none d-md-block">{{ Auth::user()->name }}</a>
    </div>
</div>