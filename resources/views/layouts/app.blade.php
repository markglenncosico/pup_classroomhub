<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · PUP ClassroomHub</title>
    <style>
        :root { --maroon:#800000; --maroon-dark:#5c0000; --gold:#f2b705; --ink:#1f1a1a; --muted:#6b6464; --bg:#fbf8f6; --line:#ece5e1; --green:#17803d; --red:#b42318; --amber:#b86e00; }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif; color:var(--ink); background:var(--bg); line-height:1.5; }
        a { color:inherit; text-decoration:none; }
        .wrap { width:min(1120px,94%); margin:0 auto; }
        header.top { background:#fff; border-bottom:1px solid var(--line); position:sticky; top:0; z-index:5; }
        .bar { display:flex; align-items:center; gap:10px 18px; flex-wrap:wrap; padding:10px 0 8px; }
        .brand { display:flex; align-items:center; gap:10px; font-weight:700; }
        .mark { width:34px; height:34px; border-radius:9px; background:var(--maroon); color:var(--gold); display:grid; place-items:center; font-weight:800; font-size:.85rem; }
        .brand em { color:var(--maroon); font-style:normal; }
        nav { display:flex; gap:4px; flex-wrap:wrap; order:3; width:100%; }
        nav a { padding:7px 13px; border-radius:8px; font-size:.92rem; font-weight:500; color:var(--muted); }
        nav a:hover { background:#f6efec; color:var(--maroon); }
        nav a.on { background:var(--maroon); color:#fff; }
        .who { font-size:.85rem; color:var(--muted); display:flex; align-items:center; gap:10px; margin-left:auto; }
        .btn { display:inline-block; padding:9px 18px; border-radius:9px; font-weight:600; font-size:.92rem; border:1.5px solid var(--maroon); background:var(--maroon); color:#fff; cursor:pointer; }
        .btn:hover { background:var(--maroon-dark); }
        .btn.ghost { background:transparent; color:var(--maroon); }
        .btn.ghost:hover { background:var(--maroon); color:#fff; }
        .btn.sm { padding:5px 12px; font-size:.82rem; }
        .btn.red { background:var(--red); border-color:var(--red); }
        .btn.green { background:var(--green); border-color:var(--green); }
        main { padding:34px 0 60px; }
        h1 { font-size:1.7rem; margin-bottom:4px; } .sub { color:var(--muted); margin-bottom:22px; }
        .panel { background:#fff; border:1px solid var(--line); border-radius:14px; padding:20px; margin-bottom:22px; }
        .panel h2 { font-size:1.05rem; margin-bottom:12px; }
        form.row { display:flex; gap:14px; flex-wrap:wrap; align-items:flex-end; }
        label { display:block; font-size:.8rem; font-weight:600; color:var(--muted); margin-bottom:4px; }
        input, select { font:inherit; padding:9px 11px; border:1.5px solid var(--line); border-radius:9px; background:#fff; min-width:150px; }
        input:focus, select:focus { outline:none; border-color:var(--maroon); }
        .grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:14px; }
        .room { border-radius:14px; padding:16px; border:1px solid var(--line); background:#fff; }
        .room b { font-size:1.5rem; display:block; }
        .room small { display:block; color:var(--muted); margin-top:8px; font-size:.85rem; }
        .room.Available { background:#f1faf4; border-color:#cfe9d8; } .room.Available b { color:var(--green); }
        .room.Occupied { background:#fdf3f2; border-color:#f3d1ce; } .room.Occupied b { color:var(--red); }
        .room.Reserved { background:#fff8e8; border-color:#f1dfae; } .room.Reserved b { color:var(--amber); }
        .tag { display:inline-block; padding:3px 11px; border-radius:999px; font-size:.76rem; font-weight:700; }
        .tag.Available,.tag.approved { background:#dcf3e4; color:var(--green); }
        .tag.Occupied,.tag.rejected,.tag.cancelled { background:#fbdedb; color:var(--red); }
        .tag.Reserved,.tag.pending { background:#fbecc4; color:var(--amber); }
        table { width:100%; border-collapse:collapse; font-size:.92rem; }
        th,td { text-align:left; padding:9px 10px; border-bottom:1px solid var(--line); vertical-align:middle; }
        th { font-size:.76rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); }
        .scroll { overflow-x:auto; }
        .flash { padding:12px 16px; border-radius:10px; margin-bottom:18px; font-size:.93rem; }
        .flash.ok { background:#e6f6ec; color:var(--green); } .flash.err { background:#fdeaea; color:var(--red); }
        .chips { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px; }
        .room small.cx { color:var(--amber); }
        details.borrow { margin-top:10px; } details.borrow summary { list-style:none; cursor:pointer; display:inline-block; }
        details.borrow summary::-webkit-details-marker { display:none; }
        details.borrow form { margin-top:8px; display:grid; gap:8px; } details.borrow input { width:100%; min-width:0; }
        .muted { color:var(--muted); } .inline { display:inline; }
        .empty { text-align:center; color:var(--muted); padding:26px; }
                .thumb { width:54px; height:54px; object-fit:cover; border-radius:8px; border:1px solid var(--line); margin-right:4px; vertical-align:middle; }
        .photo-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:14px; }
        .photo-card { background:#fff; border:1px solid var(--line); border-radius:14px; overflow:hidden; }
        .photo-card img { width:100%; height:170px; object-fit:cover; display:block; }
        .photo-card > div { padding:10px 12px; font-size:.85rem; }
        .pager { display:flex; align-items:center; gap:12px; margin-top:14px; }
        input[type=file] { max-width:260px; }    
    </style>
        <meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}">

</head>
<body>
<header class="top">
    <div class="wrap bar">
        <a href="{{ route('home') }}" class="brand"><div class="mark">PUP</div><span>Classroom<em>Hub</em></span></a>
        @auth
        <nav>
            <a href="{{ route('availability') }}" class="{{ request()->routeIs('availability') ? 'on' : '' }}">Room availability</a>
                        @if(auth()->user()->canCancelClasses())
                <a href="{{ route('usage') }}" class="{{ request()->routeIs('usage') ? 'on' : '' }}">Time in / out</a>
                <a href="{{ route('history') }}" class="{{ request()->routeIs('history') ? 'on' : '' }}">History</a>
            @endif
            @if(auth()->user()->canCancelClasses())
                <a href="{{ route('manage') }}" class="{{ request()->routeIs('manage') ? 'on' : '' }}">{{ auth()->user()->isAdmin() ? 'Cancel classes' : 'Cancel my class' }}</a>
            @endif
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.requests') }}" class="{{ request()->routeIs('admin.requests') ? 'on' : '' }}">Requests @php($pc = \App\Models\RoomRequest::where('status','pending')->count()) @if($pc)({{ $pc }})@endif</a>
                <a href="{{ route('admin.accounts') }}" class="{{ request()->routeIs('admin.accounts') ? 'on' : '' }}">Accounts</a>
                <a href="{{ route('admin.rooms') }}" class="{{ request()->routeIs('admin.rooms') ? 'on' : '' }}">Rooms</a>
                <a href="{{ route('admin.schedule') }}" class="{{ request()->routeIs('admin.schedule') ? 'on' : '' }}">Edit schedule</a>
            @endif
        </nav>
        <div class="who">
            <span>{{ auth()->user()->name }} · {{ auth()->user()->isAdmin() ? 'Admin' : 'Section account' }}</span>
            <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="btn ghost sm">Log out</button></form>
        </div>
        @else
        <nav></nav>
        @endauth
    </div>
</header>
<main>
    <div class="wrap">
        @if(session('ok'))<div class="flash ok">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="flash err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
        @yield('content')
    </div>
</main>
</body>
</html>
