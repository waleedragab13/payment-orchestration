<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title ?? 'Engaz Payment Admin' }}</title><style>body{font-family:system-ui,sans-serif;max-width:1100px;margin:2rem auto;padding:0 1rem;background:#f7f8fa;color:#17202a}nav{display:flex;gap:1rem;align-items:center;margin-bottom:2rem}nav form{margin-left:auto}a{color:#145da0}main{background:white;padding:1.25rem;border-radius:8px;box-shadow:0 1px 4px #0001}table{width:100%;border-collapse:collapse}th,td{padding:.65rem;border-bottom:1px solid #e5e7eb;text-align:left}input,textarea,select{display:block;width:100%;max-width:30rem;padding:.55rem;margin:.25rem 0 1rem;border:1px solid #cbd5e1;border-radius:4px}button{padding:.55rem .9rem;border:0;border-radius:4px;background:#145da0;color:white;cursor:pointer}.danger{background:#b42318}.muted{color:#667085}.success{background:#ecfdf3;padding:.75rem;margin-bottom:1rem}.error{background:#fef3f2;padding:.75rem;margin-bottom:1rem}</style></head>
<body>
<nav>
    <a href="{{ route('dashboard') }}">Dashboard</a>
    <a href="{{ route('admin.products.index') }}">Products</a>
    @if(auth()->user()?->hasGlobalSuperAdminRole())
        <a href="{{ route('admin.users.index') }}">Users</a>
        <a href="{{ route('admin.permissions.index') }}">Permissions</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form>
</nav>
@if(session('status'))
    <div class="success">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
<main>@yield('content')</main>
</body></html>
