@extends('layouts.admin')
@section('content')
<h1>{{ $product->name }} · API clients</h1>
<p class="muted">Secrets are displayed only once after creation or rotation.</p>
@if(session('api_client_secret'))
    <div class="success"><strong>One-time client secret:</strong><br><code>{{ session('api_client_secret') }}</code></div>
@endif
<h2>Create client</h2>
<form method="POST" action="{{ route('admin.products.api-clients.store', $product) }}">
    @csrf
    <label>Name <input name="name" value="{{ old('name') }}" required maxlength="160"></label>
    <label>Scopes</label>
    @foreach($scopes as $scope)
        <label><input type="checkbox" name="scopes[]" value="{{ $scope->id }}" @checked(in_array($scope->id, old('scopes', []), true))> {{ $scope->id }} — {{ $scope->description }}</label>
    @endforeach
    <label>Expires at (optional) <input type="date" name="expires_at" value="{{ old('expires_at') }}"></label>
    <button type="submit">Create API client</button>
</form>
<h2>Existing clients</h2>
<table>
    <tr><th>Name</th><th>Public ID</th><th>Status</th><th>Scopes</th><th>Last used</th><th>Actions</th></tr>
    @foreach($clients as $client)
        <tr>
            <td>{{ $client->name }}</td>
            <td><code>{{ $client->public_id }}</code></td>
            <td>{{ $client->status }}</td>
            <td>{{ implode(', ', $client->permittedScopes()) }}</td>
            <td>{{ $client->last_used_at?->toDateTimeString() ?? 'Never' }}</td>
            <td>
                @if($client->status === 'active')
                    <form method="POST" action="{{ route('admin.products.api-clients.rotate', [$product, $client]) }}" style="display:inline">@csrf<button>Rotate</button></form>
                    <form method="POST" action="{{ route('admin.products.api-clients.disable', [$product, $client]) }}" style="display:inline">@csrf<button class="danger">Disable</button></form>
                    <form method="POST" action="{{ route('admin.products.api-clients.revoke', [$product, $client]) }}" style="display:inline">@csrf<button class="danger">Revoke</button></form>
                @endif
            </td>
        </tr>
    @endforeach
</table>
@endsection
